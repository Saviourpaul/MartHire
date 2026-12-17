<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePlatformSocialLinksRequest;
use App\Services\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;

class PlatformSettingsController extends Controller
{
    public function __construct(private PlatformSettingsService $settings) {}

    public function updateSocialLinks(UpdatePlatformSocialLinksRequest $request): RedirectResponse
    {
        $this->settings->updateSocialLinks($request->user(), $request->validated());

        return to_route('settings.edit')->with('success', 'Social links saved.');
    }
}
