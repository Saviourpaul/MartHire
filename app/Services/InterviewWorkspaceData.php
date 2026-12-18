<?php

namespace App\Services;

use App\Enums\InterviewTemplateType;
use App\Models\ApplicationForm;
use App\Models\EmailTemplate;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\Billing\PlanLimits;
use DateTimeZone;
use Illuminate\Database\Eloquent\Collection;

class InterviewWorkspaceData
{
    public function __construct(
        private OrganizationSettingsService $organizationSettings,
        private UserPreferencesService $userPreferences,
        private EmailTemplateService $emailTemplates,
        private PlanLimits $planLimits,
        private InterviewPanelService $panel,
    ) {}

    /**
     * @param  Collection<int, EmailTemplate>|null  $effectiveTemplates
     * @return array{timezones: list<string>, timezone: string, contact_name: string, contact_phone: ?string, email_templates: list<array{type: string, label: string, subject: string, body: string}>, interview_room_available: bool, panel_members: list<array{id: int, name: string}>}
     */
    public function forApplication(ApplicationForm $application, User $actor, ?Collection $effectiveTemplates = null): array
    {
        $settings = $this->organizationSettings->forOrganization($application->organization_id);
        $effectiveTemplates ??= $this->emailTemplates->forSending($application->organization_id);
        $emailTemplates = $effectiveTemplates
            ->reject(fn ($template): bool => $template->type === InterviewTemplateType::InterviewCancel)
            ->map(fn ($template): array => [
                'type' => $template->type->value,
                'label' => $template->type->label(),
                'subject' => $template->subject,
                'body' => $template->body,
            ])->values()->all();

        return [
            'timezones' => DateTimeZone::listIdentifiers(),
            // No silent UTC fallback: with neither set, the form fills in the
            // scheduler's own browser timezone, or they choose one.
            'timezone' => $settings->default_interview_timezone
                ?? $this->userPreferences->forUser($actor)->timezone,
            'contact_name' => $settings->default_interview_contact_name ?? trim($actor->first_name.' '.$actor->last_name),
            'contact_phone' => $settings->default_interview_contact_phone ?? $actor->phone,
            'email_templates' => $emailTemplates,
            'interview_room_available' => $this->planLimits->allows($application->organization, 'interview_room'),
            'panel_members' => $this->panelMembers($application),
        ];
    }

    /**
     * Team members who could be named on this candidate's room interviews.
     *
     * @return list<array{id: int, name: string}>
     */
    private function panelMembers(ApplicationForm $application): array
    {
        return OrganizationMember::query()->where('organization_id', $application->organization_id)
            ->where('status', 'active')->with('user')
            ->get()->pluck('user')->filter()
            ->filter(fn (User $user): bool => $this->panel->canJoin($application, $user))
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => trim($user->first_name.' '.$user->last_name)])
            ->sortBy('name')->values()->all();
    }
}
