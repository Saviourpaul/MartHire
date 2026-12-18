<?php

namespace Database\Seeders;

use App\Enums\CandidatePipelineStage;
use App\Enums\JobStatus;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\ApplicantProfile;
use App\Models\ApplicationForm;
use App\Models\ApplicationStatusHistory;
use App\Models\Interview;
use App\Models\Job;
use App\Models\OrganizationMember;
use App\Models\Scopes\OrganizationScope;
use App\Models\User;
use App\Services\OrganizationOnboardingService;
use App\Services\OrganizationProvisioner;
use App\Support\OrganizationContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fictional workspace used only to capture the How It Works screenshots
 * (scripts/capture-showcase-screenshots.cjs). Every person and company here is
 * invented; run it against a throwaway database, never production:
 *
 *   php artisan db:seed --class=MarketingShowcaseSeeder --env=showcase
 *
 * Sign-in for both demo accounts uses the password "password".
 */
class MarketingShowcaseSeeder extends Seeder
{
    public const OWNER_EMAIL = 'owner@harbourline.example.test';

    public const APPLICANT_EMAIL = 'kofi.mensah@example.test';

    public function run(): void
    {
        if (strcasecmp((string) app()->environment(), 'production') === 0) {
            throw new RuntimeException('MarketingShowcaseSeeder creates demo accounts and must never run in production.');
        }

        $context = app(OrganizationContext::class);
        Carbon::setTestNow(); // real "now" so relative dates read naturally

        $owner = $this->user('Amara', 'Okafor', self::OWNER_EMAIL, 'organization');
        $organization = app(OrganizationProvisioner::class)->ensureForEmployer($owner, 'Harbourline Logistics');
        $organization->forceFill(['plan' => OrganizationPlan::Pro])->save();
        $this->completeOnboarding($owner);

        $recruiter = $this->user('Zanele', 'Dlamini', 'zanele@harbourline.example.test', 'organization');
        $context->runInOrganization($organization, function () use ($organization, $recruiter): void {
            $member = OrganizationMember::firstOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $recruiter->id],
                ['role' => OrganizationRole::Recruiter, 'status' => 'active'],
            );
            $member->onboardingProgress()->firstOrCreate([], [
                'current_step' => 'complete',
                'completed_steps' => app(OrganizationOnboardingService::class)->stepsFor($member),
                'skipped_steps' => [],
                'completed_at' => now(),
            ]);
        });

        $jobs = collect([
            ['Operations Manager', 'Operations', 'Lagos', 'NG', 'full_time', 'on_site', JobStatus::Open, 3],
            ['Senior Data Analyst', 'Data & Analytics', 'Nairobi', 'KE', 'full_time', 'hybrid', JobStatus::Open, 6],
            ['Customer Success Lead', 'Customer Success', 'Accra', 'GH', 'full_time', 'remote', JobStatus::Open, 9],
            ['Fleet Coordinator', 'Operations', 'Kigali', 'RW', 'contract', 'on_site', JobStatus::Open, 12],
            ['Finance Associate', 'Finance', 'Johannesburg', 'ZA', 'full_time', 'hybrid', JobStatus::Open, 15],
            ['Product Designer', 'Design', 'Remote', 'NG', 'full_time', 'remote', JobStatus::Closed, 40],
        ])->map(fn (array $job) => $context->runInOrganization($organization, fn () => Job::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
            ['organization_id' => $organization->id, 'title' => $job[0]],
            [
                'employer_id' => $owner->id,
                'company' => $organization->name,
                'description' => '<p>Harbourline Logistics is hiring a '.$job[0].' to help our teams move goods across the continent reliably.</p><h3>What you will do</h3><ul><li>Own day-to-day delivery for your area</li><li>Work closely with regional teams</li><li>Report progress clearly to leadership</li></ul>',
                'category' => $job[1], 'location' => $job[2], 'country_code' => $job[3],
                'employment_type' => $job[4], 'workplace_type' => $job[5], 'status' => $job[6],
                'start_date' => now()->addDays(30), 'due_date' => now()->addDays(45 - $job[7]),
                'created_at' => now()->subDays($job[7]),
            ],
        )));

        $applicant = $this->user('Kofi', 'Mensah', self::APPLICANT_EMAIL, 'applicant');
        ApplicantProfile::updateOrCreate(['user_id' => $applicant->id], [
            'professional_headline' => 'Data analyst · logistics and supply chain',
            'about' => 'Analyst with six years of experience turning fleet and warehouse data into decisions.',
        ]);

        $people = [
            ['Kofi', 'Mensah', 1, CandidatePipelineStage::Interview, $applicant],
            ['Nia', 'Wanjiru', 1, CandidatePipelineStage::Shortlisted],
            ['Tariq', 'Haddad', 1, CandidatePipelineStage::Interview],
            ['Ifeoma', 'Eze', 0, CandidatePipelineStage::Interview],
            ['Lindiwe', 'Mokoena', 4, CandidatePipelineStage::Shortlisted],
            ['Samuel', 'Owusu', 2, CandidatePipelineStage::Submitted],
            ['Aïcha', 'Traoré', 2, CandidatePipelineStage::Shortlisted],
            ['Brian', 'Otieno', 1, CandidatePipelineStage::Submitted],
            ['Chidinma', 'Nwosu', 0, CandidatePipelineStage::Submitted],
            ['Yusuf', 'Abdi', 3, CandidatePipelineStage::Submitted],
            ['Grace', 'Achieng', 2, CandidatePipelineStage::Interview],
            ['Jean-Paul', 'Habimana', 3, CandidatePipelineStage::Shortlisted],
            ['Thandiwe', 'Ndlovu', 4, CandidatePipelineStage::Submitted],
            ['Emeka', 'Obi', 0, CandidatePipelineStage::Rejected],
            ['Fatou', 'Diallo', 5, CandidatePipelineStage::Selected],
            ['Musa', 'Bello', 0, CandidatePipelineStage::Submitted],
            ['Esi', 'Boateng', 2, CandidatePipelineStage::Submitted],
            ['Daniel', 'Kiplagat', 1, CandidatePipelineStage::Rejected],
        ];

        $order = [
            CandidatePipelineStage::Submitted, CandidatePipelineStage::Shortlisted,
            CandidatePipelineStage::Interview, CandidatePipelineStage::Selected,
        ];

        foreach ($people as $index => $person) {
            [$first, $last, $jobIndex, $stage] = $person;
            $user = $person[4] ?? $this->user($first, $last, strtolower(Str::ascii(str_replace(' ', '', $first.'.'.$last))).'@example.test', 'applicant');
            $job = $jobs[$jobIndex];
            $submitted = now()->subDays(1 + ($index * 7) % 13)->subHours($index * 3);

            $context->runInOrganization($organization, function () use ($organization, $owner, $recruiter, $job, $user, $stage, $submitted, $index, $order): void {
                $application = ApplicationForm::updateOrCreate(
                    ['job_id' => $job->id, 'user_id' => $user->id],
                    [
                        'organization_id' => $organization->id,
                        'reference' => sprintf('HL-%05d', 24010 + $index),
                        'status' => $stage, 'submitted_at' => $submitted,
                        'first_name' => $user->first_name, 'last_name' => $user->last_name,
                        'email' => $user->email, 'phone' => '+2348030000'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                        'country_code' => $job->country_code, 'city' => $job->location,
                    ],
                );
                $application->forceFill(['created_at' => $submitted, 'updated_at' => $submitted])->saveQuietly();

                $path = $stage === CandidatePipelineStage::Rejected
                    ? [CandidatePipelineStage::Submitted, CandidatePipelineStage::Rejected]
                    : array_slice($order, 0, array_search($stage, $order, true) + 1);
                ApplicationStatusHistory::where('application_form_id', $application->id)->delete();
                $previous = null;
                foreach ($path as $step => $status) {
                    ApplicationStatusHistory::create([
                        'organization_id' => $organization->id, 'application_form_id' => $application->id,
                        'from_status' => $previous?->value, 'to_status' => $status->value,
                        'changed_by' => $step === 0 ? null : ($step % 2 ? $recruiter->id : $owner->id),
                        'remarks' => match ($status) {
                            CandidatePipelineStage::Shortlisted => 'Strong logistics background; meets every essential criterion.',
                            CandidatePipelineStage::Interview => 'Invited to a panel interview.',
                            CandidatePipelineStage::Selected => 'Panel agreed unanimously. Offer approved.',
                            CandidatePipelineStage::Rejected => 'Experience does not yet match the seniority of the role.',
                            default => null,
                        },
                        'created_at' => $submitted->copy()->addDays($step),
                    ]);
                    $previous = $status;
                }

                // Grace (index 10) is left unscheduled so the "Schedule interview" form can be captured.
                if ($stage === CandidatePipelineStage::Interview && $index !== 10) {
                    $start = now()->addDays(1 + $index % 4)->setTime(9 + $index % 6, $index % 2 ? 30 : 0);
                    Interview::updateOrCreate(['application_form_id' => $application->id], [
                        'organization_id' => $organization->id,
                        'mode' => $index % 3 ? 'online' : 'onsite',
                        'platform' => $index % 3 ? 'google_meet' : null,
                        'meeting_link' => $index % 3 ? 'https://meet.example.test/harbourline-panel' : null,
                        'venue_name' => $index % 3 ? null : 'Harbourline House, Victoria Island',
                        'address' => $index % 3 ? null : '12 Marina Road, Lagos',
                        'contact_name' => 'Zanele Dlamini',
                        'start_at' => $start, 'end_at' => $start->copy()->addMinutes(45), 'timezone' => 'Africa/Lagos',
                        'status' => 'scheduled',
                        'candidate_response' => $index % 2 ? 'confirmed' : 'pending',
                    ]);
                }
            });
        }

        $this->secondEmployerApplications($applicant);
    }

    /** A second employer so the job seeker dashboard shows applications at several stages. */
    private function secondEmployerApplications(User $applicant): void
    {
        $context = app(OrganizationContext::class);
        $owner = $this->user('Halima', 'Yusuf', 'owner@savannahealth.example.test', 'organization');
        $organization = app(OrganizationProvisioner::class)->ensureForEmployer($owner, 'Savanna Health Partners');
        $this->completeOnboarding($owner);

        foreach ([
            ['Supply Chain Analyst', 'Kampala', 'UG', CandidatePipelineStage::Shortlisted, 4],
            ['Business Intelligence Analyst', 'Kigali', 'RW', CandidatePipelineStage::Submitted, 2],
        ] as $index => [$title, $city, $country, $stage, $daysAgo]) {
            $context->runInOrganization($organization, function () use ($organization, $owner, $applicant, $title, $city, $country, $stage, $daysAgo, $index): void {
                $job = Job::withoutGlobalScope(OrganizationScope::class)->updateOrCreate(
                    ['organization_id' => $organization->id, 'title' => $title],
                    [
                        'employer_id' => $owner->id, 'company' => $organization->name,
                        'description' => '<p>Help Savanna Health Partners keep essential medicines moving.</p>',
                        'category' => 'Data & Analytics', 'location' => $city, 'country_code' => $country,
                        'employment_type' => 'full_time', 'workplace_type' => 'hybrid', 'status' => JobStatus::Open,
                        'start_date' => now()->addDays(30), 'due_date' => now()->addDays(20),
                    ],
                );
                $submitted = now()->subDays($daysAgo);
                ApplicationForm::updateOrCreate(['job_id' => $job->id, 'user_id' => $applicant->id], [
                    'organization_id' => $organization->id, 'reference' => sprintf('SH-%05d', 31200 + $index),
                    'status' => $stage, 'submitted_at' => $submitted,
                    'first_name' => $applicant->first_name, 'last_name' => $applicant->last_name,
                    'email' => $applicant->email, 'phone' => '+233240001100', 'country_code' => $country, 'city' => $city,
                ])->forceFill(['created_at' => $submitted])->saveQuietly();
            });
        }
    }

    private function user(string $first, string $last, string $email, string $role): User
    {
        $user = User::updateOrCreate(['email' => $email], [
            'first_name' => $first, 'last_name' => $last, 'name' => $first.' '.$last,
            'password' => Hash::make('password'), 'role' => $role,
        ]);
        $user->forceFill(['email_verified_at' => now(), 'status' => 'active', 'approved_at' => now()])->save();

        return $user;
    }

    private function completeOnboarding(User $owner): void
    {
        $membership = OrganizationMember::withoutGlobalScope(OrganizationScope::class)->where('user_id', $owner->id)->firstOrFail();
        $membership->onboardingProgress()->firstOrFail()->forceFill([
            'current_step' => 'complete',
            'completed_steps' => app(OrganizationOnboardingService::class)->stepsFor($membership),
            'completed_at' => now(),
        ])->save();
    }
}
