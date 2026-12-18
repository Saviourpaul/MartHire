@php
    // Accounts created with Google have no password; they confirm with an emailed code.
    $confirmsWithCode = filled(auth()->user()?->google_id);
    $closeChallengeSent = session('security_challenge_purpose') === \App\Enums\SecurityActionPurpose::AccountClose->value;
    $challengeId = $closeChallengeSent ? session('security_challenge_id') : old('challenge_id');
    $codeErrors = array_merge($errors->userDeletion->get('code'), $errors->get('code'));
@endphp
<section aria-labelledby="delete-account-heading">
    <header class="nw-panel-heading">
        <span class="nw-eyebrow">{{ __('Account management') }}</span>
        <h2 id="delete-account-heading">{{ __('Delete account') }}</h2>
        <p>{{ __('Permanently delete your account and its data. Save any information you want to keep before continuing.') }}</p>
    </header>

    <x-danger-button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        {{ __('Delete account') }}
    </x-danger-button>

    @if ($confirmsWithCode)
        {{-- Kept outside the deletion form: forms cannot be nested. --}}
        <form id="account-close-code-form" method="post" action="{{ route('security-challenges.store') }}" hidden>
            @csrf
            <input type="hidden" name="purpose" value="{{ \App\Enums\SecurityActionPurpose::AccountClose->value }}">
        </form>
    @endif

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty() || $closeChallengeSent || $codeErrors !== []" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="nw-modal-content">
            @csrf
            @method('delete')

            <header class="nw-panel-heading">
                <span class="nw-eyebrow">{{ __('Please confirm') }}</span>
                <h2 id="confirm-user-deletion-title">{{ __('Delete your account?') }}</h2>
                <p id="confirm-user-deletion-description">
                    @if ($confirmsWithCode)
                        {{ __('This permanently deletes your account and its data. We will email you a 6-digit code to confirm.') }}
                    @else
                        {{ __('This permanently deletes your account and its data. Enter your password to confirm.') }}
                    @endif
                </p>
            </header>

            <div class="nw-form-stack">
                @if ($confirmsWithCode)
                    <input type="hidden" name="challenge_id" value="{{ $challengeId }}">
                    @if ($challengeId)
                        <p class="nw-form-hint" role="status">{{ __('We sent a code to :email. It expires in 15 minutes.', ['email' => auth()->user()->email]) }}</p>
                    @endif
                    <div>
                        <x-input-label for="delete_account_code" :value="__('Confirmation code')" />
                        <x-text-input id="delete_account_code" name="code" error-bag="userDeletion" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" />
                        <x-input-error id="delete_account_code-error" :messages="$codeErrors" />
                    </div>
                    <div>
                        <x-secondary-button type="submit" form="account-close-code-form">
                            {{ $challengeId ? __('Send a new code') : __('Email me a code') }}
                        </x-secondary-button>
                    </div>
                @else
                    <div>
                        <x-input-label for="delete_account_password" :value="__('Password')" />
                        <x-text-input id="delete_account_password" name="password" error-bag="userDeletion" type="password" autocomplete="current-password" />
                        <x-input-error id="delete_account_password-error" :messages="$errors->userDeletion->get('password')" />
                    </div>
                @endif

                <x-form.actions>
                    <x-slot:cancel>
                        <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                    </x-slot:cancel>
                    <x-danger-button>{{ __('Delete account') }}</x-danger-button>
                </x-form.actions>
            </div>
        </form>
    </x-modal>
</section>
