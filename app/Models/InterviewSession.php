<?php

namespace App\Models;

use App\Enums\InterviewSessionStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The video room of one interview version. */
class InterviewSession extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = [
        'organization_id', 'interview_id', 'interview_version', 'livekit_room', 'status',
        'opened_at', 'started_at', 'ended_at', 'ended_by', 'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'interview_version' => 'integer',
            'status' => InterviewSessionStatus::class,
            'opened_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
        ];
    }

    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(InterviewParticipant::class, 'session_id');
    }

    /** @param Builder<InterviewSession> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [InterviewSessionStatus::Open, InterviewSessionStatus::Live]);
    }

    protected function parentOrganizationId(): ?int
    {
        return Interview::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->interview_id)->value('organization_id');
    }
}
