<?php

namespace App\Models;

use App\Enums\InterviewPanelRole;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member named on a Marthire room interview. Removal keeps the row (removed_at) for the record. */
class InterviewPanelist extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['organization_id', 'interview_id', 'user_id', 'role', 'added_by', 'removed_at'];

    protected function casts(): array
    {
        return [
            'role' => InterviewPanelRole::class,
            'removed_at' => 'immutable_datetime',
        ];
    }

    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<InterviewPanelist> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('removed_at');
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }

    protected function parentOrganizationId(): ?int
    {
        return Interview::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->interview_id)->value('organization_id');
    }
}
