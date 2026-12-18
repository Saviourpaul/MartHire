<?php

namespace App\Http\Controllers;

use App\Enums\JobAlertFrequency;
use App\Models\Job;
use App\Services\ApplicantProfileChecklistService;
use App\Services\ApplicantProfileService;
use App\Services\CandidateJobPreferenceService;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guided first-run setup for applicants. It only renders steps: every step
 * saves through the existing applicant profile endpoints, so validation,
 * storage, and activity logging stay in one place.
 */
class ApplicantOnboardingController extends Controller
{
    public const STEPS = ['resume', 'personal', 'summary', 'skills', 'experience', 'education', 'preferences', 'done'];

    public function __construct(
        private readonly ApplicantProfileService $profiles,
        private readonly CandidateJobPreferenceService $preferences,
    ) {}

    public function show(Request $request, ?string $step = null): View
    {
        $step ??= self::STEPS[0];
        $user = $request->user();
        $index = array_search($step, self::STEPS, true);
        $stepCount = count(self::STEPS);
        $meta = $this->stepMeta();

        return view('applicant.onboarding.show', [
            'user' => $user,
            'step' => $step,
            'meta' => $meta[$step],
            'stepNumber' => $index + 1,
            'stepCount' => $stepCount,
            'progressLabel' => __('Step :current of :total · :label', [
                'current' => $index + 1,
                'total' => $stepCount,
                'label' => $meta[$step]['label'],
            ]),
            'previousUrl' => $index > 0 ? route('applicant.onboarding.show', self::STEPS[$index - 1]) : null,
            'nextUrl' => $index < $stepCount - 1 ? route('applicant.onboarding.show', self::STEPS[$index + 1]) : route('client.dashboard'),
            'applicantProfile' => $this->profiles->forUser($user),
            'hasResume' => $this->profiles->hasAvailableResume($this->profiles->forUser($user)),
            'jobPreferences' => $this->preferences->forUser($user),
            'countries' => $step === 'personal' ? app(LocationService::class)->countries() : [],
            'jobTypes' => Job::EMPLOYMENT_TYPES,
            'jobAlertFrequencies' => JobAlertFrequency::cases(),
            'checklist' => $step === 'done' ? app(ApplicantProfileChecklistService::class)->forUser($user) : null,
        ]);
    }

    /** @return array<string, array{label: string, icon: string, title: string, text: string, points: list<string>}> */
    private function stepMeta(): array
    {
        return [
            'resume' => [
                'label' => __('Résumé'),
                'icon' => 'file',
                'title' => __('Your résumé travels with every application'),
                'text' => __('Upload it once and it is attached when you apply through Marthire. You can replace it at any time.'),
                'points' => [__('PDF, DOC, DOCX, RTF, or TXT up to 10 MB.'), __('It is shared with an employer when you apply to their job.')],
            ],
            'personal' => [
                'label' => __('Personal details'),
                'icon' => 'user',
                'title' => __('The details every application needs'),
                'text' => __('Employers use these to recognise and contact you. They are required before you can apply.'),
                'points' => [__('Your email address is already verified.'), __('Your photo helps hiring teams put a face to your name.')],
            ],
            'summary' => [
                'label' => __('Professional summary'),
                'icon' => 'pencil',
                'title' => __('Introduce yourself in a sentence'),
                'text' => __('A clear headline and short summary are the first things a hiring team reads on your profile.'),
                'points' => [__('Keep the headline under 160 characters.'), __('Links to LinkedIn, GitHub, or a portfolio are optional.')],
            ],
            'skills' => [
                'label' => __('Skills'),
                'icon' => 'layers',
                'title' => __('Show what you are great at'),
                'text' => __('Skills appear on your profile and help employers understand your strengths at a glance.'),
                'points' => [__('Add up to 30 skills.'), __('Press Enter or type a comma to add each one.')],
            ],
            'experience' => [
                'label' => __('Experience'),
                'icon' => 'briefcase',
                'title' => __('Where you have worked'),
                'text' => __('Add your most recent roles. You can add more, edit, or remove them later from your profile.'),
                'points' => [__('Start with your current or latest job.'), __('No experience yet? Skip this step.')],
            ],
            'education' => [
                'label' => __('Education'),
                'icon' => 'book',
                'title' => __('Your schools and qualifications'),
                'text' => __('Degrees, diplomas, certificates, and courses all count.'),
                'points' => [__('Dates are optional.'), __('You can add more later from your profile.')],
            ],
            'preferences' => [
                'label' => __('Work preferences'),
                'icon' => 'sliders',
                'title' => __('Tell us what you are looking for'),
                'text' => __('Save the roles, places, and ways of working you want. They are kept with your profile.'),
                'points' => [__('Every field except job alerts is optional.'), __('Change these later in Settings.')],
            ],
            'done' => [
                'label' => __('Done'),
                'icon' => 'check-circle',
                'title' => __('You are ready to apply'),
                'text' => __('Your profile is saved. Anything you skipped can be finished from your dashboard checklist.'),
                'points' => [],
            ],
        ];
    }
}
