<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One panelist's private notes on one interview. Only the author ever reads them. */
class InterviewNote extends Model
{
    use BelongsToOrganization;

    // The author and interview are set by the controller, never from request input.
    protected $fillable = [];

    protected function casts(): array
    {
        return ['body' => 'encrypted'];
    }

    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    protected function parentOrganizationId(): ?int
    {
        return Interview::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->interview_id)->value('organization_id');
    }
}
