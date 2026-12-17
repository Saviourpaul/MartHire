<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AccountLifecycleService;
use App\Services\EmailVerificationService;
use App\Services\PlatformSettingsService;
use App\Support\ExpirationResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    /**function: googleLogin
     * Direct user to Google for authentication.
     *
     */
    public function googleLogin(Request $request): SymfonyRedirectResponse
    {
        // Legacy account_type query strings are ignored. Existing Google-linked
        // employers still authenticate as their stored role in the callback.
        $request->session()->forget('oauth_registration_intent');

        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function googleAuthentication(Request $request, EmailVerificationService $emailVerification, PlatformSettingsService $settings, AccountLifecycleService $accounts): RedirectResponse|Response|JsonResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            $request->session()->forget('oauth_registration_intent');

            $googleId = (string) $googleUser->getId();
            $email = strtolower((string) $googleUser->getEmail());
            $verified = filter_var($googleUser->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (! $email || ! $verified) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your Google email is not verified.',
                ]);
            }

            $user = User::where('google_id', $googleId)->first();

            if ($user && strcasecmp($user->email, $email) !== 0) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your Google email does not match this account. Sign in with your registered email address.',
                ]);
            }

            if (! $user) {
                $user = User::where('email', $email)->first();

                if ($user) {
                    if ($user->google_id && $user->google_id !== $googleId) {
                        return redirect()->route('login')->withErrors([
                            'email' => 'This email is already linked to another Google account.',
                        ]);
                    }

                    $update = ['google_id' => $googleId];

                    // Local email was never verified: Google has now proved ownership.
                    // Preserve the existing account-linking policy of rotating a
                    // pre-registration password before activating the account.
                    $unverified = ! $user->email_verified_at;
                    if ($unverified) {
                        $update['password'] = Hash::make(Str::random(40));
                    }

                    $user->update($update);
                    if ($unverified) {
                        // Whoever registered this address before its owner proved it may still be
                        // signed in: end every earlier session before the owner takes the account.
                        $accounts->revoke($user);
                    }
                } else {
                    $user = DB::transaction(function () use ($settings, $googleUser, $googleId, $email, $accounts): User {
                        $settings->lockRegistrationSettings();
                        $existing = User::query()->where('google_id', $googleId)->orWhere('email', $email)->lockForUpdate()->first();
                        if ($existing) {
                            if (strcasecmp($existing->email, $email) !== 0 || ($existing->google_id && $existing->google_id !== $googleId)) {
                                throw ValidationException::withMessages(['email' => 'This email is already linked to another Google account.']);
                            }
                            $update = ['google_id' => $googleId];
                            $unverified = ! $existing->email_verified_at;
                            if ($unverified) {
                                $update['password'] = Hash::make(Str::random(40));
                            }
                            $existing->update($update);
                            if ($unverified) {
                                $accounts->revoke($existing); // as above: end sessions opened before the owner verified
                            }

                            return $existing;
                        }
                        $settings->assertPublicRegistrationEnabled();

                        $givenName = trim((string) ($googleUser->user['given_name'] ?? ''));
                        $familyName = trim((string) ($googleUser->user['family_name'] ?? ''));
                        $displayName = trim((string) $googleUser->getName());
                        $emailName = trim((string) Str::before($email, '@'));

                        $firstName = $givenName ?: ($displayName ?: ($emailName ?: 'Applicant'));
                        $lastName = $familyName;
                        $name = $givenName !== '' && $familyName !== ''
                            ? trim($givenName.' '.$familyName)
                            : $displayName;

                        if ($name === '') {
                            $name = trim($givenName.' '.$familyName);
                        }

                        if ($name === '') {
                            $name = $emailName ?: 'Google applicant';
                        }

                        return User::create([
                            'name' => $name,
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'email' => $email,
                            'google_id' => $googleId,
                            'password' => Hash::make(Str::random(40)),
                            'role' => UserRole::Applicant,
                            'status' => UserStatus::Pending,
                        ]);
                    });
                }
            }

            // Google supplied an email_verified=true claim. Use the same atomic
            // transition as verification by code so activation and the
            // one-time delayed welcome mail remain consistent across providers.
            $isNewApplicant = $user->wasRecentlyCreated && $user->isApplicant();
            $user = $emailVerification->verifyTrustedEmail($user, $email);

            if (! $user) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your account has been suspended. Please contact support.',
                ]);
            }

            Auth::login($user);
            $accounts->recordSuccessfulLogin($user);
            $request->session()->regenerate();
            $request->session()->put('auth.version', (int) $user->authentication_version);

            // Brand-new Google applicants start guided profile setup.
            return redirect()->intended($isNewApplicant
                ? route('applicant.onboarding.show', absolute: false)
                : route('dashboard', absolute: false));
        } catch (ValidationException $exception) {
            return redirect()->route('login')->withErrors($exception->errors());
        } catch (InvalidStateException $exception) {
            return app(ExpirationResponse::class)->session($request, oauth: true);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in could not be completed. Please try again.',
            ]);
        }
    }
}
