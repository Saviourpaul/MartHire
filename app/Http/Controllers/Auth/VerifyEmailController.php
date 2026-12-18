<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyEmailCodeRequest;
use App\Services\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerifyEmailController extends Controller
{
    public function __invoke(
        VerifyEmailCodeRequest $request,
        EmailVerificationService $emailVerification,
    ): RedirectResponse {
        if (! $emailVerification->verifyCode($request->user(), $request->validated('code'))) {
            return $this->logoutSuspendedUser($request);
        }

        $request->session()->regenerate();

        // Newly verified applicants start guided profile setup unless they were
        // heading somewhere specific (for example, a job they wanted to apply to).
        $landing = $request->user()->isApplicant()
            ? route('applicant.onboarding.show', absolute: false)
            : route('dashboard', absolute: false);

        return redirect()
            ->intended($landing)
            ->with('success', 'Your email has been verified. Welcome to Marthire.');
    }

    private function logoutSuspendedUser(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors(['email' => 'Your account has been suspended. Please contact support.']);
    }
}
