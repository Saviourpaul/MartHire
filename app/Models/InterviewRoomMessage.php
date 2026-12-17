<?php

namespace App\Models;

use App\Enums\InterviewParticipantKind;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One chat line in an interview room. Everyone in the room sees it, the
 * candidate included. Only the server creates these and broadcasts them.
 */
class InterviewRoomMessage extends Model
{
    use BelongsToOrganization, HasUlids;

    // Who sent it and where are set by InterviewRoomChat, never from request input.
    protected $fillable = [];

    protected $hidden = ['user_id', 'organization_id', 'interview_id', 'session_id'];

    protected function casts(): array
    {
        return [
            'sender_kind' => InterviewParticipantKind::class,
            'body' => 'encrypted',
        ];
    }

    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(InterviewSession::class, 'session_id');
    }

    /** @return array{id: string, name: string, kind: string, body: string, sent_at: string} */
    public function broadcastPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->sender_name,
            'kind' => $this->sender_kind->value,
            'body' => $this->body,
            'sent_at' => $this->created_at->toIso8601String(),
        ];
    }

    protected function parentOrganizationId(): ?int
    {
        return Interview::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->interview_id)->value('organization_id');
    }
}
