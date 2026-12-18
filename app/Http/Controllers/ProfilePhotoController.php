<?php

namespace App\Http\Controllers;

use App\Models\ApplicationForm;
use App\Models\User;
use App\Services\ProfilePhotoStore;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Delivers private profile photos to viewers the policies allow. */
class ProfilePhotoController extends Controller
{
    public function __construct(private readonly ProfilePhotoStore $photos) {}

    public function user(User $user): Response
    {
        Gate::authorize('viewProfilePhoto', $user);

        return $this->photos->response($user->profile_image_path);
    }

    public function application(ApplicationForm $applicationForm): Response
    {
        Gate::authorize('viewProfilePhoto', $applicationForm);

        return $this->photos->response($applicationForm->profile_image_path);
    }
}
