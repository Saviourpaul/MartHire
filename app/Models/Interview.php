<?php

namespace App\Models;

use App\Enums\CandidatePipelineStage;
use App\Enums\InterviewCandidateResponse;
use App\Enums\InterviewMode;
use App\Enums\InterviewPlatform;
use App\Enums\InterviewStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Carbon\CarbonImmutable;
use Database\Factories\InterviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class Interview extends Model
{
    /** @use HasFactory<InterviewFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id', 'application_form_id', 'mode', 'platform', 'meeting_link',
        'venue_name', 'address', 'what_to_bring', 'directions', 'instructions',
        'contact_name', 'contact_phone', 'start_at', 'end_at', 'timezone', 'status',
        'candidate_response', 'responded_at', 'version',
    ];

    protected $attributes = ['status' => 'scheduled', 'candidate_response' => 'pending', 'version' => 1];

    protected function casts(): array
    {
        return [
            'mode' => InterviewMode::class,
            'platform' => InterviewPlatform::class,
            'status' => InterviewStatus::class,
            'candidate_response' => InterviewCandidateResponse::class,
            'start_at' => 'immutable_datetime',
            'end_at' => 'immutable_datetime',
            'responded_at' => 'immutable_datetime',
            'version' => 'integer',
        ];
    }

    public function applicationForm(): BelongsTo
    {
        return $this->belongsTo(ApplicationForm::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CandidateMessage::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(InterviewSession::class);
    }

    public function panelists(): HasMany
    {
        return $this->hasMany(InterviewPanelist::class);
    }

    public function roomMessages(): HasMany
    {
        return $this->hasMany(InterviewRoomMessage::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(InterviewNote::class);
    }

    public function canBeCompleted(): bool
    {
        return $this->applicationForm?->status === CandidatePipelineStage::Interview
            && $this->status->isActive()
            && $this->candidate_response !== InterviewCandidateResponse::Declined
            && $this->start_at !== null && $this->end_at !== null
            && $this->end_at->greaterThan($this->start_at)
            && $this->end_at->lessThanOrEqualTo(now());
    }

    public function joinWindowOpensAt(): CarbonImmutable
    {
        return $this->start_at->subMinutes((int) config('interviews.room.join_early_minutes', 15));
    }

    public function joinWindowClosesAt(): CarbonImmutable
    {
        return $this->end_at->addMinutes((int) config('interviews.room.join_late_minutes', 30));
    }

    public function isInJoinWindow(): bool
    {
        return now()->betweenIncluded($this->joinWindowOpensAt(), $this->joinWindowClosesAt());
    }

    /** Online in Marthire's own video room rather than an external meeting link. */
    public function usesBuiltInRoom(): bool
    {
        return $this->mode === InterviewMode::Online && $this->platform?->isBuiltInRoom() === true;
    }

    /**
     * The candidate's link to the room: signed, tied to this version (a reschedule
     * invalidates it) and expiring when the join window closes. It does not log
     * anyone in; the room route still requires sign-in and checks the policy.
     */
    public function roomLink(): string
    {
        return URL::temporarySignedRoute(
            'interviews.room.show',
            $this->joinWindowClosesAt(),
            ['interview' => $this->getKey(), 'version' => $this->version],
        );
    }

    protected function parentOrganizationId(): ?int
    {
        return ApplicationForm::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->application_form_id)->value('organization_id');
    }
}
