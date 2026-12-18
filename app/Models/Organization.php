<?php

namespace App\Models;

use App\Enums\OrganizationPlan;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    // Billing columns are written only by verified Polar webhooks (forceFill), never mass-assigned.
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return [
            'plan' => OrganizationPlan::class,
            'subscription_ends_at' => 'datetime',
            'subscription_cancel_at_period_end' => 'boolean',
            'polar_synced_at' => 'datetime',
            'pending_plan_change_at' => 'datetime',
            'subscription_period_starts_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Organization $organization): void {
            if (blank($organization->slug)) {
                $base = mb_substr(Str::slug($organization->name) ?: 'organization', 0, 220);
                $slug = $base;
                $suffix = 2;
                while (static::query()->where('slug', $slug)->exists()
                    || (Schema::hasTable('organization_slug_aliases') && OrganizationSlugAlias::query()->where('slug', $slug)->exists())) {
                    $slug = $base.'-'.$suffix++;
                }
                $organization->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function settings(): HasOne
    {
        return $this->hasOne(OrganizationSetting::class);
    }

    public function slugAliases(): HasMany
    {
        return $this->hasMany(OrganizationSlugAlias::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
