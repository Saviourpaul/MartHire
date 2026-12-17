<?php

namespace App\Models;

use App\Enums\InterviewParticipantKind;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person (or the co-pilot agent) in one session, with an opaque room identity. */
class InterviewParticipant extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'session_id', 'organization_id', 'user_id', 'identity', 'kind', 'first_joined_at',
        'last_left_at', 'connected_seconds', 'join_count', 'removed_at', 'removed_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => InterviewParticipantKind::class,
            'first_joined_at' => 'immutable_datetime',
            'last_left_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
            'connected_seconds' => 'integer',
            'join_count' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(InterviewSession::class, 'session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function parentOrganizationId(): ?int
    {
        return InterviewSession::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->session_id)->value('organization_id');
    }
}
