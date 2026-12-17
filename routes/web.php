<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AccountDeletionController;
use App\Http\Controllers\Admin\JobManagementController;
use App\Http\Controllers\Admin\OrganizationDemoRequestController as AdminOrganizationDemoRequestController;
use App\Http\Controllers\Admin\PlatformSettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\ApplicationDocumentDownloadController;
use App\Http\Controllers\ApplicationDocumentPreviewController;
use App\Http\Controllers\ApplicantOnboardingController;
use App\Http\Controllers\ApplicantProfileController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\CandidateJobPreferenceController;
use App\Http\Controllers\SecurityChallengeController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InterviewPanelController;
use App\Http\Controllers\InterviewResponseController;
use App\Http\Controllers\InterviewNoteController;
use App\Http\Controllers\InterviewRoomChatController;
use App\Http\Controllers\InterviewRoomController;
use App\Http\Controllers\InterviewRoomModerationController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\JobTeamController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationBillingController;
use App\Http\Controllers\OrganizationApplicationController;
use App\Http\Controllers\OrganizationDashboardController;
use App\Http\Controllers\OrganizationDemoRequestController;
use App\Http\Controllers\OrganizationDemoFollowupController;
use App\Http\Controllers\OrganizationDemoSetupController;
use App\Http\Controllers\OrganizationOnboardingController;
use App\Http\Controllers\OrganizationEmailTemplateController;
use App\Http\Controllers\OrganizationInterviewController;
use App\Http\Controllers\OrganizationSettingsController;
use App\Http\Controllers\OrganizationTeamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\PublicMediaController;
use App\Http\Controllers\PublicJobController;
use App\Http\Controllers\PublicOrganizationCareerController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\WorkableJobController;
use App\Http\Controllers\WorkableWebhookController;
use App\Models\ApplicationDocument;
use App\Models\ApplicationForm;
use App\Models\CandidateMessage;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\Job;
use App\Models\OrganizationMember;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

// Application references are stable route identifiers for private application
// pages. Keep numeric primary keys as lookup-only legacy aliases; the controllers
// authorize before redirecting safe GET requests to the reference URL.
Route::bind('applicationForm', function (string $value): ApplicationForm {
    $application = ApplicationForm::withoutGlobalScope(OrganizationScope::class)
        ->where('reference', $value)
        ->first();

    if ($application) {
        return $application;
    }

    abort_unless(ctype_digit($value), 404);

    return ApplicationForm::withoutGlobalScope(OrganizationScope::class)->findOrFail($value);
});

// Bind private resources before organization middleware, then authorize them in
// the existing document/interview policies after the context is initialized.
Route::bind('applicationDocument', fn (string $value) => ApplicationDocument::withoutGlobalScope(OrganizationScope::class)->findOrFail($value));
Route::bind('interviewPanelist', fn (string $value) => InterviewPanelist::withoutGlobalScope(OrganizationScope::class)->findOrFail($value));
Route::bind('candidateMessage', fn (string $value) => CandidateMessage::withoutGlobalScope(OrganizationScope::class)->findOrFail($value));
Route::bind('interview', fn (string $value, RoutingRoute $route) => str_starts_with($route->getName() ?? '', 'interviews.response')
    ? (int) $value
    : Interview::withoutGlobalScope(OrganizationScope::class)->findOrFail($value));

// Same reasoning as the applicationForm binding above: implicit binding runs
// before InitializeOrganizationContext sets the active organization.
Route::bind('organizationMember', fn (string $value) => OrganizationMember::withoutGlobalScope(OrganizationScope::class)
    ->findOrFail($value));

// Native jobs bind by slug, unscoped (same ordering reason as above); JobPolicy /
// OrganizationPermissions re-check real org ownership on every job action.
Route::bind('job', fn (string $value) => Job::withoutGlobalScope(OrganizationScope::class)
    ->where('slug', $value)->firstOrFail());

Route::get('/', [PublicJobController::class, 'home'])->name('home');
Route::view('services', 'Services')->name('services');

Route::get('request-demo', [OrganizationDemoRequestController::class, 'create'])->name('organization-demo.create');
Route::post('request-demo', [OrganizationDemoRequestController::class, 'store'])
    ->middleware('throttle:6,1')->name('organization-demo.store');
Route::get('organization-setup/{token}', [OrganizationDemoSetupController::class, 'show'])
    ->middleware('throttle:20,1')->name('organization-demo.setup.show');
Route::post('organization-setup/{token}', [OrganizationDemoSetupController::class, 'store'])
    ->middleware('throttle:6,1')->name('organization-demo.setup.store');
Route::middleware(['signed', 'throttle:20,1'])->get('demo-request-updates/{token}', [OrganizationDemoFollowupController::class, 'show'])
    ->name('organization-demo.followup.show');
Route::middleware(['signed', 'throttle:6,1'])->post('demo-request-updates/{token}', [OrganizationDemoFollowupController::class, 'store'])
    ->name('organization-demo.followup.store');

Route::get('About', function () {
    return view('About');
});

Route::get('ContactUs', function () {
    return view('ContactUs');
})->name('contact');

Route::view('pricing', 'Pricing')->name('pricing');

Route::view('how-it-works', 'HowItWorks')->name('how-it-works');
Route::view('terms-of-service', 'legal.terms-of-service')->name('terms-of-service');
Route::view('privacy-policy', 'legal.privacy-policy')->name('privacy-policy');

// Shared-hosting-safe delivery for explicitly public images. Private applicant
// documents retain their authenticated preview/download routes below.
Route::get('media/{path}', PublicMediaController::class)
    ->where('path', '.*')->name('public-media.show');

// One public board includes published organization jobs and imported postings.
// Preserve Workable URLs while native jobs use their own slug-based destinations.
Route::get('jobs', [PublicJobController::class, 'index'])->name('jobs.index');
Route::get('jobs/{job}', [PublicJobController::class, 'show'])->name('jobs.show');
Route::get('organizations/{slug}/careers', PublicOrganizationCareerController::class)->name('organizations.careers.show');
Route::get('jobs/{job}/apply', [JobApplicationController::class, 'create'])
    ->middleware(['auth', 'verified', 'active.account', 'role:applicant'])->name('applications.create');
Route::post('jobs/{job}/apply', [JobApplicationController::class, 'store'])
    ->middleware(['auth', 'verified', 'active.account', 'role:applicant', 'throttle:application-submit'])->name('applications.store');
Route::get('workable-jobs', [PublicJobController::class, 'index'])->name('workable-jobs.index');
Route::get('workable-jobs/{id}', [WorkableJobController::class, 'show'])->name('workable-jobs.show');

// Hosted applications keep their destination; roles without one show the form preview.
Route::get('workable-jobs/{id}/apply', [WorkableJobController::class, 'apply'])
    ->middleware(['auth', 'verified', 'active.account', 'role:applicant'])->name('workable-jobs.apply');

// Native apply submission: validates, queues the application, dispatches the outbox job.
Route::post('workable-jobs/{id}/apply', [WorkableJobController::class, 'store'])
    ->middleware(['auth', 'verified', 'active.account', 'role:applicant', 'throttle:application-submit'])->name('workable-jobs.apply.store');

// Workable webhook endpoint (no auth, verified by signature)
Route::post('webhooks/workable', [WorkableWebhookController::class, 'handle'])
    ->name('webhooks.workable');

// Polar billing webhooks: Standard Webhooks signature checked by PolarSignatureValidator,
// stored in webhook_calls and processed by ProcessPolarWebhook on the queue.
Route::webhooks('webhooks/polar', 'polar');

// Public, token-based: reachable whether or not the invited person already
// has an account. InitializeOrganizationContext special-cases this prefix.
Route::get('team-invitations/{token}', [TeamInvitationController::class, 'show'])->name('team-invitations.show');
Route::post('team-invitations/{token}/accept', [TeamInvitationController::class, 'accept'])
    ->middleware('throttle:team-invitations')->name('team-invitations.accept');
Route::post('team-invitations/{token}/decline', [TeamInvitationController::class, 'decline'])
    ->middleware('throttle:team-invitations')->name('team-invitations.decline');

// Versioned signed links work for candidates without requiring an account login.
// Expiration is set when generating signed URLs (see InterviewController::sendInvitation).
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('interviews/{interview}/{response}', [InterviewResponseController::class, 'show'])
        ->whereNumber('interview')->where('response', 'confirmed|declined')->name('interviews.response');
    Route::post('interviews/{interview}/{response}', [InterviewResponseController::class, 'store'])
        ->whereNumber('interview')->where('response', 'confirmed|declined')->name('interviews.response.store');
});

// Marthire Interview Room: the invitation's signed, versioned link. It does not log anyone in.
Route::get('interviews/{interview}/room', [InterviewRoomController::class, 'candidate'])
    ->whereNumber('interview')->middleware(['signed', 'auth', 'verified', 'active.account', 'throttle:30,1'])
    ->name('interviews.room.show');
Route::post('interviews/{interview}/room/pass', [InterviewRoomController::class, 'candidatePass'])
    ->whereNumber('interview')->middleware(['auth', 'verified', 'active.account', 'throttle:room-pass'])
    ->name('interviews.room.pass');
Route::get('interviews/{interview}/room/chat', [InterviewRoomChatController::class, 'candidateIndex'])
    ->whereNumber('interview')->middleware(['auth', 'verified', 'active.account', 'throttle:room-chat-read'])
    ->name('interviews.room.chat.index');
Route::post('interviews/{interview}/room/chat', [InterviewRoomChatController::class, 'candidateStore'])
    ->whereNumber('interview')->middleware(['auth', 'verified', 'active.account', 'throttle:room-chat'])
    ->name('interviews.room.chat.store');

Route::middleware(['auth', 'verified', 'active.account', 'throttle:downloads'])->group(function () {
    Route::get('application-documents/{applicationDocument}/preview', ApplicationDocumentPreviewController::class)->name('application-documents.preview');
    Route::get('application-documents/{applicationDocument}/download', ApplicationDocumentDownloadController::class)->name('application-documents.download');
});

// Profile photos are personal data: never on the public media endpoint.
Route::middleware(['auth', 'verified', 'active.account'])->group(function () {
    Route::get('profile-photos/users/{user}', [ProfilePhotoController::class, 'user'])
        ->whereNumber('user')->name('profile-photos.user');
    Route::get('profile-photos/applications/{applicationForm}', [ProfilePhotoController::class, 'application'])
        ->name('profile-photos.application');
});

// Generic entry point: every login/registration/verification redirect keeps
// using route('dashboard'); it just forwards each role to its own dashboard.
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified', 'active.account', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/analytics', [AdminDashboardController::class, 'analytics'])->name('dashboard.analytics');
    Route::get('dashboard/active-users', [AdminDashboardController::class, 'activeUsers'])->name('dashboard.active-users');

    Route::middleware('can:demo_requests.review')->prefix('demo-requests')->name('demo-requests.')->group(function () {
        Route::get('/', [AdminOrganizationDemoRequestController::class, 'index'])->name('index');
        Route::get('{demoRequest}', [AdminOrganizationDemoRequestController::class, 'show'])->whereNumber('demoRequest')->name('show');
        Route::post('{demoRequest}/claim', [AdminOrganizationDemoRequestController::class, 'claim'])->whereNumber('demoRequest')->name('claim');
        Route::post('{demoRequest}/notes', [AdminOrganizationDemoRequestController::class, 'note'])->whereNumber('demoRequest')->name('notes.store');
        Route::post('{demoRequest}/guided-demo', [AdminOrganizationDemoRequestController::class, 'guidedDemo'])->whereNumber('demoRequest')->name('guided-demo');
        Route::post('{demoRequest}/request-information', [AdminOrganizationDemoRequestController::class, 'requestInformation'])->whereNumber('demoRequest')->name('request-information');
        Route::post('{demoRequest}/approve', [AdminOrganizationDemoRequestController::class, 'approve'])->whereNumber('demoRequest')->name('approve');
        Route::post('{demoRequest}/reject', [AdminOrganizationDemoRequestController::class, 'reject'])->whereNumber('demoRequest')->name('reject');
        Route::post('{demoRequest}/duplicate', [AdminOrganizationDemoRequestController::class, 'duplicate'])->whereNumber('demoRequest')->name('duplicate');
        Route::post('{demoRequest}/resend-invitation', [AdminOrganizationDemoRequestController::class, 'resend'])->whereNumber('demoRequest')->name('resend');
    });

    // Job moderation is restricted to verified administrators. Keep the
    // status routes ahead of the slug-bound detail route.
    Route::get('jobs', [JobManagementController::class, 'index'])->name('jobs.index');
    Route::get('jobs/open', [JobManagementController::class, 'open'])->name('jobs.open');
    Route::get('jobs/closed', [JobManagementController::class, 'closed'])->name('jobs.closed');
    Route::get('jobs/suspended', [JobManagementController::class, 'suspended'])->name('jobs.suspended');
    Route::post('jobs/{job}/suspend', [JobManagementController::class, 'suspend'])->name('jobs.suspend');
    Route::get('jobs/{job}', [JobManagementController::class, 'show'])->name('jobs.show');
    Route::delete('jobs/{job}', [JobManagementController::class, 'destroy'])->name('jobs.destroy');

    // User management: one shared table view (admin/users/index.blade.php) reused
    // across every category; AccountLifecycleService owns the actual guard rules
    // (last-admin protection, self-demotion, organization-owner protection).
    Route::get('/organizations', [UserManagementController::class, 'organizations'])->name('users.organizations');
    Route::get('/applicants', [UserManagementController::class, 'applicants'])->name('users.applicants');
    Route::get('/administrators', [UserManagementController::class, 'administrators'])->name('users.administrators');
    Route::get('/suspended', [UserManagementController::class, 'suspended'])->name('users.suspended');
    Route::get('users/deletions', [AccountDeletionController::class, 'index'])->name('users.deletions.index');
    Route::get('/organizations/export', [UserManagementController::class, 'exportOrganizations'])->name('users.organizations.export');
    Route::get('/applicants/export', [UserManagementController::class, 'exportApplicants'])->name('users.applicants.export');
    Route::get('/administrators/export', [UserManagementController::class, 'exportAdministrators'])->name('users.administrators.export');
    Route::get('/suspended/export', [UserManagementController::class, 'exportSuspended'])->name('users.suspended.export');
    Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
    Route::patch('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::get('users/{user}/applicant-resume/preview', [UserManagementController::class, 'previewApplicantResume'])
        ->whereNumber('user')->middleware('throttle:downloads')->name('users.applicant-resume.preview');
    Route::get('users/{user}/applicant-resume', [UserManagementController::class, 'downloadApplicantResume'])
        ->whereNumber('user')->middleware('throttle:downloads')->name('users.applicant-resume.download');
    Route::get('users/{user}/identification-document/preview', [UserManagementController::class, 'previewIdentificationDocument'])
        ->whereNumber('user')->middleware('throttle:downloads')->name('users.identification-document.preview');
    Route::get('users/{user}/identification-document', [UserManagementController::class, 'downloadIdentificationDocument'])
        ->whereNumber('user')->middleware('throttle:downloads')->name('users.identification-document.download');
    Route::post('users/{user}/suspend', [UserManagementController::class, 'suspend'])->name('users.suspend');
    Route::post('users/{user}/activate', [UserManagementController::class, 'activate'])->name('users.activate');
    Route::delete('users/{user}', [UserManagementController::class, 'destroy'])->withTrashed()->name('users.destroy');
    Route::post('users/{user}/password-reset', [UserManagementController::class, 'sendPasswordReset'])->name('users.password-reset');
});

Route::middleware(['auth', 'verified', 'active.account', 'role:organization', 'organization.onboarding.complete'])->prefix('organisations')->name('organisations.')->group(function () {
    Route::middleware('active.account')->prefix('onboarding')->name('onboarding.')->group(function () {
        Route::get('/', [OrganizationOnboardingController::class, 'show'])->name('show');
        Route::post('welcome', [OrganizationOnboardingController::class, 'saveWelcome'])->name('welcome');
        Route::patch('profile', [OrganizationOnboardingController::class, 'saveProfile'])->name('profile');
        Route::post('invitations', [OrganizationOnboardingController::class, 'inviteTeam'])->middleware('throttle:team-invitations')->name('invitations');
        Route::post('skip/{step}', [OrganizationOnboardingController::class, 'skip'])->whereIn('step', ['profile', 'team'])->name('skip');
        Route::post('back', [OrganizationOnboardingController::class, 'back'])->name('back');
        Route::post('finish', [OrganizationOnboardingController::class, 'finish'])->name('finish');

    });
    Route::get('dashboard', [OrganizationDashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/analytics', [OrganizationDashboardController::class, 'analytics'])->name('dashboard.analytics');

    // Candidate pipeline: a single filterable table (applied()/?stage=) plus a
    // detail view; movePipeline() already enforces legal stage transitions and
    // per-role permissions via MoveCandidatePipelineRequest + OrganizationPermissions.
    Route::get('candidates', [OrganizationApplicationController::class, 'applied'])->name('candidates.index');
    Route::get('candidates/export', [OrganizationApplicationController::class, 'export'])->name('candidates.export');
    Route::get('candidates/{applicationForm}', [OrganizationApplicationController::class, 'show'])->name('candidates.show');
    Route::patch('candidates/{applicationForm}/move', [OrganizationApplicationController::class, 'movePipeline'])->name('candidates.move');

    // Organization-scoped interview messages. The controller and request both
    // re-authorize against the active organization context.
    Route::get('email-templates', [OrganizationEmailTemplateController::class, 'index'])->name('email-templates.index');
    Route::put('email-templates/{type}', [OrganizationEmailTemplateController::class, 'update'])->name('email-templates.update');

    Route::middleware('active.account')->group(function () {
        Route::get('candidates/{applicationForm}/interviews/create', [OrganizationInterviewController::class, 'create'])->name('interviews.create');
        Route::get('interviews/{interview}/edit', [OrganizationInterviewController::class, 'edit'])->name('interviews.edit');
        Route::patch('interviews/{interview}/complete', [OrganizationInterviewController::class, 'complete'])->name('interviews.complete');
        Route::post('interviews/{interview}/panelists', [InterviewPanelController::class, 'store'])->name('interviews.panelists.store');
        Route::delete('interview-panelists/{interviewPanelist}', [InterviewPanelController::class, 'destroy'])->name('interviews.panelists.destroy');
        Route::get('interviews/{interview}/room', [InterviewRoomController::class, 'employer'])->name('interviews.room.show');
        Route::post('interviews/{interview}/room/pass', [InterviewRoomController::class, 'employerPass'])
            ->middleware('throttle:room-pass')->name('interviews.room.pass');
        Route::get('interviews/{interview}/room/chat', [InterviewRoomChatController::class, 'employerIndex'])
            ->middleware('throttle:room-chat-read')->name('interviews.room.chat.index');
        Route::post('interviews/{interview}/room/chat', [InterviewRoomChatController::class, 'employerStore'])
            ->middleware('throttle:room-chat')->name('interviews.room.chat.store');
        Route::post('interviews/{interview}/room/end', [InterviewRoomModerationController::class, 'end'])
            ->middleware('throttle:room-moderate')->name('interviews.room.end');
        Route::post('interviews/{interview}/room/remove', [InterviewRoomModerationController::class, 'remove'])
            ->middleware('throttle:room-moderate')->name('interviews.room.remove');
        Route::get('interviews/{interview}/notes', [InterviewNoteController::class, 'show'])
            ->middleware('throttle:room-notes')->name('interviews.notes.show');
        Route::put('interviews/{interview}/notes', [InterviewNoteController::class, 'update'])
            ->middleware('throttle:room-notes')->name('interviews.notes.update');
        Route::middleware('throttle:candidate-email')->group(function () {
            Route::post('candidates/{applicationForm}/interviews', [OrganizationInterviewController::class, 'store'])->name('interviews.store');
            Route::post('candidates/{applicationForm}/interviews/preview', [OrganizationInterviewController::class, 'preview'])->name('interviews.preview');
            Route::patch('interviews/{interview}', [OrganizationInterviewController::class, 'update'])->name('interviews.update');
            Route::post('interviews/{interview}/cancel', [OrganizationInterviewController::class, 'cancel'])->name('interviews.cancel');
            Route::post('candidate-messages/{candidateMessage}/retry', [OrganizationInterviewController::class, 'retry'])->name('interviews.retry');
        });
    });

    // Plan and subscription: OrganizationPolicy::manageBilling gates every action.
    Route::middleware('active.account')->prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [OrganizationBillingController::class, 'show'])->name('show');
        Route::post('checkout', [OrganizationBillingController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
        Route::post('portal', [OrganizationBillingController::class, 'portal'])->middleware('throttle:10,1')->name('portal');
        // Plan changes on the existing Polar subscription (Update Subscription), never a second checkout.
        Route::get('change', [OrganizationBillingController::class, 'confirmChange'])->name('change.confirm');
        Route::post('change', [OrganizationBillingController::class, 'change'])->middleware('throttle:10,1')->name('change');
        Route::post('change/cancel', [OrganizationBillingController::class, 'cancelChange'])->middleware('throttle:10,1')->name('change.cancel');
    });

    // Hiring team roster: OrganizationPolicy::manageTeam gates every action.
    Route::get('team', [OrganizationTeamController::class, 'index'])->name('team.index');
    Route::post('team/invitations', [OrganizationTeamController::class, 'storeInvitation'])
        ->middleware('throttle:team-invitations')->name('team.invitations.store');
    Route::patch('team/members/{organizationMember}', [OrganizationTeamController::class, 'updateMember'])->name('team.members.update');
    Route::delete('team/members/{organizationMember}', [OrganizationTeamController::class, 'destroyMember'])->name('team.members.destroy');

    // Native job postings (the org's own jobs, the candidate pipeline runs on these).
    // JobPolicy gates every action; {job} binds by slug (unscoped bind above).
    Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('jobs/create', [JobController::class, 'create'])->name('jobs.create');
    Route::post('jobs', [JobController::class, 'store'])->name('jobs.store');
    Route::get('jobs/{job}', [JobController::class, 'employerShow'])->name('jobs.show');
    Route::patch('jobs/{job}/team', [JobTeamController::class, 'update'])->middleware('active.account')->name('jobs.team.update');
    Route::get('jobs/{job}/edit', [JobController::class, 'edit'])->name('jobs.edit');
    Route::patch('jobs/{job}', [JobController::class, 'update'])->name('jobs.update');
    Route::post('jobs/{job}/close', [JobController::class, 'close'])->name('jobs.close');
    Route::delete('jobs/{job}', [JobController::class, 'destroy'])->name('jobs.destroy');
});

// Guided first-run setup for applicants; each step saves through the profile endpoints below.
Route::middleware(['auth', 'verified', 'active.account', 'role:applicant'])->prefix('onboarding')->name('applicant.onboarding.')->group(function () {
    Route::get('{step?}', [ApplicantOnboardingController::class, 'show'])
        ->whereIn('step', ApplicantOnboardingController::STEPS)->name('show');
});

Route::middleware(['auth', 'verified', 'active.account', 'role:applicant'])->prefix('client')->name('client.')->group(function () {
    Route::get('dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('applications/{applicationForm}', [JobApplicationController::class, 'show'])
        ->middleware('active.account')->name('applications.show');
});

Route::middleware(['auth', 'organization.onboarding.complete'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'edit'])->middleware(['verified', 'active.account'])->name('settings.edit');
    Route::patch('/settings/appearance', [SettingsController::class, 'updateAppearance'])->middleware(['verified', 'active.account'])->name('settings.appearance.update');
    Route::patch('/settings/notifications', [SettingsController::class, 'updateNotificationPreferences'])
        ->middleware(['verified', 'active.account'])->name('settings.notifications.update');
    Route::patch('/settings/notifications/sound', [SettingsController::class, 'updateNotificationSound'])
        ->middleware(['verified', 'active.account'])->name('settings.notifications.sound.update');
    Route::middleware(['verified', 'active.account'])->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/preview', [NotificationController::class, 'preview'])->name('preview');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::patch('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::patch('/{notification}/read', [NotificationController::class, 'read'])->name('read');
    });
    Route::patch('/settings/organization', [OrganizationSettingsController::class, 'update'])
        ->middleware(['verified', 'active.account', 'role:organization'])->name('settings.organization.update');
    Route::patch('/settings/social-links', [PlatformSettingsController::class, 'updateSocialLinks'])
        ->middleware(['verified', 'active.account', 'role:admin'])->name('settings.social-links.update');
    Route::middleware(['verified', 'active.account', 'role:applicant'])->group(function () {
        Route::patch('/settings/job-preferences', [CandidateJobPreferenceController::class, 'update'])->name('settings.job-preferences.update');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('profile.destroy');
    // Google-only accounts have no password; sensitive actions are confirmed by an emailed code.
    Route::post('/security-challenges', [SecurityChallengeController::class, 'store'])
        ->middleware(['verified', 'active.account'])->name('security-challenges.store');
    Route::middleware(['verified', 'active.account', 'role:applicant'])->prefix('profile')->name('profile.')->group(function () {
        Route::patch('details', [ApplicantProfileController::class, 'updateDetails'])->name('details.update');
        Route::patch('skills', [ApplicantProfileController::class, 'updateSkills'])->name('skills.update');
        Route::post('resume', [ApplicantProfileController::class, 'storeResume'])->name('resume.store');
        Route::get('resume', [ApplicantProfileController::class, 'downloadResume'])->name('resume.download');
        Route::delete('resume', [ApplicantProfileController::class, 'removeResume'])->name('resume.destroy');
        Route::post('employments', [ApplicantProfileController::class, 'storeEmployment'])->name('employments.store');
        Route::patch('employments/{employment}', [ApplicantProfileController::class, 'updateEmployment'])->whereNumber('employment')->name('employments.update');
        Route::delete('employments/{employment}', [ApplicantProfileController::class, 'destroyEmployment'])->whereNumber('employment')->name('employments.destroy');
        Route::post('education', [ApplicantProfileController::class, 'storeEducation'])->name('education.store');
        Route::patch('education/{education}', [ApplicantProfileController::class, 'updateEducation'])->whereNumber('education')->name('education.update');
        Route::delete('education/{education}', [ApplicantProfileController::class, 'destroyEducation'])->whereNumber('education')->name('education.destroy');
    });

    // Cascading country -> state -> city lookups for the profile form's
    // location picker (and anywhere else that needs them).
    // Three segments avoid World's optional-prefix /{prefix?}/states|cities routes.
    Route::get('lookups/locations/states', [LocationController::class, 'states'])->name('locations.states');
    Route::get('lookups/locations/cities', [LocationController::class, 'cities'])->name('locations.cities');
});

// Email template preview routes (for testing)
if (app()->environment('local')) {
    Route::get('/email-test/{template}', function (string $template) {
        $templates = [
            'welcome' => ['view' => 'emails.welcome', 'data' => ['dashboardUrl' => route('dashboard')]],
            'security-notice' => ['view' => 'emails.security-notice', 'data' => ['message' => 'Your password was changed successfully.']],
            'verification-code' => ['view' => 'emails.verification-code', 'data' => ['code' => '123456', 'minutes' => 10]],
            'reset-password' => ['view' => 'emails.auth.reset-password', 'data' => [
                'user' => (object) ['first_name' => 'John', 'name' => 'John Doe'],
                'url' => 'http://example.com/reset',
                'expires' => 60,
            ]],
            'interview-message' => ['view' => 'emails.interview-message', 'data' => [
                'subject' => 'Interview Invitation',
                'organizationName' => 'Acme Corp',
                'body' => 'You have been invited to interview for the Software Engineer position.',
                'confirmUrl' => 'http://example.com/confirm',
                'declineUrl' => 'http://example.com/decline',
            ]],
            'workflow-alert' => ['view' => 'emails.workflow-alert', 'data' => [
                'title' => 'Application Status Update',
                'alertMessage' => 'Your application for Software Engineer at Acme Corp has been moved to the next stage.',
                'actionUrl' => 'http://example.com/application/123',
            ]],
            'security-challenge' => ['view' => 'emails.security-challenge', 'data' => [
                'greeting' => 'Hello John,',
                'code' => '789012',
                'purposeLabel' => 'verify your identity',
            ]],
            'team-invitation' => ['view' => 'emails.team-invitation', 'data' => [
                'firstName' => 'John',
                'organizationName' => 'Acme Corp',
                'roleLabel' => 'Hiring Manager',
                'actionUrl' => 'http://example.com/team-invitation/abc123',
                'expiresAt' => 'Dec 15, 2024, 5:00 PM',
            ]],
            'demo-request' => ['view' => 'emails.demo-request', 'data' => [
                'subject' => 'New Demo Request',
                'greeting' => 'Hello Admin,',
                'lines' => [
                    'A new demo request has been submitted.',
                    'Company: Acme Corp',
                    'Contact: John Doe',
                ],
                'actionLabel' => 'Review Request',
                'actionUrl' => 'http://example.com/admin/demo-requests/1',
            ]],
            'demo-setup' => ['view' => 'emails.demo-setup', 'data' => [
                'url' => 'http://example.com/organization-setup/token123',
                'contactName' => 'John Doe',
                'companyName' => 'Acme Corp',
                'expiresInDays' => 7,
            ]],
        ];

        if (!isset($templates[$template])) {
            abort(404, 'Template not found');
        }

        // Render the email view directly (it already uses mail::message component which handles Markdown rendering)
        $html = view($templates[$template]['view'], $templates[$template]['data'])->render();

        return response($html)->header('Content-Type', 'text/html');
    })->name('email-test');
}

require __DIR__.'/auth.php';
