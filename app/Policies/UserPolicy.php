<?php

namespace App\Policies;

use App\Models\OrganizationMember;
use App\Models\Scopes\OrganizationScope;
use App\Models\User;
use App\Support\OrganizationPermissions;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function __construct(private OrganizationPermissions $permissions) {}

    /**
     * An account photo is visible to its owner, platform admins, and active
     * teammates in the viewer's current organization (the team page).
     */
    public function viewProfilePhoto(User $viewer, User $subject): bool
    {
        if ($viewer->is($subject) || $viewer->isAdmin()) {
            return true;
        }

        $membership = $this->permissions->membership($viewer);

        return $membership !== null && OrganizationMember::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $membership->organization_id)
            ->where('user_id', $subject->id)
            ->exists();
    }

    /** The admin queue of scheduled and completed account deletions. */
    public function viewAccountDeletions(User $viewer): bool
    {
        return $viewer->isAdmin();
    }

    /**
     * An applicant's résumé and identification document, opened from admin user
     * management. Non-applicant subjects have no such files: report not found.
     */
    public function viewApplicantFiles(User $viewer, User $subject): Response
    {
        if (! $viewer->isAdmin()) {
            return Response::deny();
        }

        return $subject->isApplicant() ? Response::allow() : Response::denyAsNotFound();
    }
}
