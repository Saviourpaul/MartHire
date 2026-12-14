<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, the class is PHPUnit\Framework\TestCase. Tests that use Laravel
| services or helpers must extend the application's TestCase so the framework is booted.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

use App\Enums\OrganizationMemberStatus;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Scopes\OrganizationScope;
use App\Models\User;
use App\Services\OrganizationProvisioner;
use App\Support\OrganizationContext;
use App\Support\RateLimiting\AbuseGuard;
use App\Support\RateLimiting\RateLimitCacheRepository;
use Illuminate\Cache\RateLimiter as RateLimiterManager;
use Illuminate\Support\Facades\RateLimiter as RateLimiterFacade;
use Tests\Support\UnavailableCacheStore;

/** @return array{0: Organization, 1: User} */
function organizationWithOwner(): array
{
    $owner = User::factory()->organization()->create();
    $organization = app(OrganizationProvisioner::class)->ensureForEmployer($owner);
    $membership = OrganizationMember::withoutGlobalScope(OrganizationScope::class)->where('user_id', $owner->id)->firstOrFail();
    $membership->onboardingProgress()->firstOrFail()->forceFill([
        'current_step' => 'complete',
        'completed_steps' => ['welcome', 'profile', 'team', 'finish'],
        'completed_at' => now(),
    ])->save();

    return [$organization, $owner];
}

/**
 * Members finish onboarding by default: every workspace route sends members
 * with incomplete onboarding to the onboarding flow first. Pass false to test
 * that flow itself.
 */
function addOrganizationMember(Organization $organization, OrganizationRole $role, OrganizationMemberStatus $status = OrganizationMemberStatus::Active, bool $completeOnboarding = true): OrganizationMember
{
    $user = User::factory()->organization()->create();

    return app(OrganizationContext::class)->runInOrganization($organization, function () use ($organization, $user, $role, $status, $completeOnboarding): OrganizationMember {
        $member = OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => $status,
        ]);

        if ($completeOnboarding) {
            completeOrganizationOnboarding($member);
        }

        return $member;
    });
}

function completeOrganizationOnboarding(OrganizationMember $member): void
{
    app(OrganizationContext::class)->runInOrganization($member->organization, fn () => $member->onboardingProgress()->updateOrCreate([], [
        'current_step' => 'complete',
        'completed_steps' => ['welcome', 'profile', 'team', 'finish'],
        'completed_at' => now(),
    ]));
}

/** An organization account (its own new organization) that has finished onboarding. */
function onboardedOrganizationUser(): User
{
    return organizationWithOwner()[1];
}

function useUnavailableRateLimitStore(): void
{
    app('cache')->extend('unavailable', function ($app, array $config) {
        return $app['cache']->repository(new UnavailableCacheStore, $config);
    });

    config([
        'cache.stores.unavailable' => ['driver' => 'unavailable'],
        'rate_limiting.store' => 'unavailable',
        'rate_limiting.fail_open' => true,
    ]);

    $app = app();
    $app->forgetInstance(RateLimitCacheRepository::class);
    $app->forgetInstance(AbuseGuard::class);
    $app->forgetInstance(RateLimiterManager::class);
    RateLimiterFacade::clearResolvedInstance(RateLimiterManager::class);

    UnavailableCacheStore::$attempts = 0;
    $app->make(AbuseGuard::class)->registerLimiters();
}
