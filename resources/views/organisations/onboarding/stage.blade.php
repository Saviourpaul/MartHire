@php
    $stepEyebrow = __('Step :current of :total', ['current' => $currentStepNumber, 'total' => $stepCount]);
@endphp
<div class="nw-ob-stage" data-organization-onboarding data-step="{{ $currentStep }}"
    data-show-url="{{ route('organisations.onboarding.show') }}"
    data-validation-title="{{ __('Please review the highlighted fields.') }}"
    data-request-error="{{ __('We could not save this step. Your entries are still here; please try again.') }}"
    data-saving-message="{{ __('Saving your progress…') }}"
    x-data="organizationOnboarding(@js($onboardingInitialState))"
    x-on:organization-onboarding-retry-invitees.window="replaceInvitees($event.detail)">


    @if ($currentStep === 'welcome')
        <x-onboarding.step id="onboarding-welcome" :eyebrow="$stepEyebrow"
            :heading="__('Welcome to your hiring workspace, :name', ['name' => auth()->user()->first_name])"
            :lead="__('Tell us how you work so we can tailor setup suggestions.')"
            :icon="$panel['icon']" :panel-title="$panel['title']" :panel-text="$panel['text']">
            @include('organisations.onboarding.partials.server-errors')

            <form method="POST" action="{{ route('organisations.onboarding.welcome') }}" class="nw-ob-form" id="onboarding-welcome-form">
                @csrf
                <fieldset aria-describedby="onboarding-focus-hint">
                    <legend class="nw-label">{{ __('How will you use Marthire?') }} <span aria-hidden="true">*</span></legend>
                    <p id="onboarding-focus-hint" class="nw-ob-hint">{{ __('Choose the role that best matches your day-to-day work.') }}</p>
                    <div class="nw-ob-choices nw-ob-choices--spaced">
                        @foreach ($focusOptions as $value => $label)
                            <label class="nw-ob-chip">
                                <input type="radio" name="recruitment_focus" value="{{ $value }}"
                                    @checked(old('recruitment_focus', $progress->recruitment_focus) === $value) required>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-input-error :messages="$errors->get('recruitment_focus')" />
            </form>

            <div class="nw-ob-actions">
                <div class="nw-ob-actions__end">
                    <button type="submit" form="onboarding-welcome-form" class="nw-ob-button" data-onboarding-primary>
                        {{ __('Continue') }} <x-icon name="arrow-right" />
                    </button>
                </div>
            </div>

            <x-slot:panel>
                <x-onboarding.panel-points :points="$panel['points']" />
            </x-slot:panel>
        </x-onboarding.step>
    @elseif ($currentStep === 'profile')
        <x-onboarding.step id="onboarding-profile" :eyebrow="$stepEyebrow"
            :heading="__('Create your organization profile')"
            :lead="__('Add the name candidates will recognize. You can add more company details now or whenever you’re ready.')"
            :icon="$panel['icon']" :panel-title="$panel['title']" :panel-text="$panel['text']">
            @include('organisations.onboarding.partials.server-errors')

            <form id="onboarding-profile-form" method="POST" action="{{ route('organisations.onboarding.profile') }}"
                enctype="multipart/form-data" class="nw-ob-form">
                @csrf
                @method('PATCH')
                <input type="hidden" name="version" value="{{ $settings->version }}">

                <div class="nw-field">
                    <label class="nw-label" for="onboarding-name">{{ __('Organization name') }} <span aria-hidden="true">*</span></label>
                    <input class="nw-input" id="onboarding-name" name="name" maxlength="255" required x-model="companyName" autocomplete="organization">
                    <x-input-error for="onboarding-name" :messages="$errors->get('name')" />
                </div>

                <div class="nw-field nw-organization-image-upload">
                    <span class="nw-label" id="onboarding-logo-label">{{ __('Organization logo') }} <span class="nw-ob-optional">{{ __('(optional)') }}</span></span>
                    <input id="onboarding-logo" name="company_logo" x-ref="imageInput" type="file" class="nw-sr-only nw-ob-drop-input"
                        accept="image/png,image/jpeg,image/webp" aria-labelledby="onboarding-logo-label"
                        aria-describedby="onboarding-logo-hint onboarding-logo-error"
                        x-on:change="previewImage($event)">
                    <label class="nw-ob-drop" for="onboarding-logo" x-show="!previewUrl">
                        <span class="nw-ob-drop__icon" aria-hidden="true"><x-icon name="upload" /></span>
                        <strong>{{ __('Upload company logo') }}</strong>
                        <span class="nw-ob-hint" id="onboarding-logo-hint">{{ __('JPG, PNG, or WebP. Up to 2 MB.') }}</span>
                    </label>
                    <div class="nw-ob-file" x-show="previewUrl" x-cloak>
                        <template x-if="previewUrl">
                            <img class="nw-ob-file__thumb" :src="previewUrl" alt="" width="44" height="44"
                                x-on:error="imagePreviewFailed($refs.imageInput)">
                        </template>
                        <span x-text="hasSelectedImage ? selectedImageName : @js(__('Current logo'))"></span>
                        <span class="nw-ob-file__actions">
                            <label class="nw-ob-link" for="onboarding-logo">{{ __('Replace') }}</label>
                            <button class="nw-ob-link" type="button" x-show="hasSelectedImage"
                                x-on:click="clearSelectedImage($refs.imageInput)">{{ __('Remove selected image') }}</button>
                        </span>
                    </div>
                    <p class="nw-field__error" id="onboarding-logo-error" x-show="imageError" x-cloak x-text="imageError" role="alert"></p>
                    @if ($settings->companyLogoUrl())
                        <label class="nw-checkbox-label">
                            <input class="nw-checkbox" type="checkbox" name="remove_company_logo" value="1"
                                x-model="removeSavedImage" x-on:change="toggleSavedImageRemoval($event, $refs.imageInput)"
                                x-bind:disabled="hasSelectedImage">
                            <span>{{ __('Remove current logo') }}</span>
                        </label>
                    @endif
                    <x-input-error :messages="$errors->get('company_logo')" />
                    <x-input-error :messages="$errors->get('remove_company_logo')" />
                </div>

                <details class="nw-ob-disclosure" @if (old('industry', $settings->industry) || old('organization_size', $settings->organization_size) || old('about', $settings->about) || $errors->hasAny(['industry', 'organization_size', 'about'])) open @endif>
                    <summary><x-icon name="plus" /> {{ __('Add company details (optional)') }}</summary>
                    <div class="nw-ob-grid">
                        <div class="nw-field">
                            <label class="nw-label" for="onboarding-industry">{{ __('Industry') }}</label>
                            <input class="nw-input" id="onboarding-industry" name="industry" maxlength="100" x-model="industry" placeholder="{{ __('e.g. Technology') }}">
                            <x-input-error for="onboarding-industry" :messages="$errors->get('industry')" />
                        </div>
                        <div class="nw-field">
                            <label class="nw-label" for="onboarding-size">{{ __('Organization size') }}</label>
                            <select class="nw-input" id="onboarding-size" name="organization_size">
                                <option value="">{{ __('Choose a range') }}</option>
                                @foreach (['1-10', '11-50', '51-200', '201-500', '501-1000', '1000+'] as $size)
                                    <option value="{{ $size }}" @selected(old('organization_size', $settings->organization_size) === $size)>
                                        {{ $size }} {{ __('employees') }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error for="onboarding-size" :messages="$errors->get('organization_size')" />
                        </div>
                        <div class="nw-field is-full">
                            <label class="nw-label" for="onboarding-about">{{ __('About your organization') }}</label>
                            <textarea class="nw-input" id="onboarding-about" name="about" rows="4" maxlength="2000" x-model="about"></textarea>
                            <x-input-error for="onboarding-about" :messages="$errors->get('about')" />
                        </div>
                    </div>
                </details>
            </form>

            @include('organisations.onboarding.partials.actions', ['skip' => 'profile', 'form' => 'onboarding-profile-form'])

            <x-slot:panel>
                <x-onboarding.panel-points :points="$panel['points']" />
            </x-slot:panel>
        </x-onboarding.step>
    @elseif ($currentStep === 'team')
        <x-onboarding.step id="onboarding-team" :eyebrow="$stepEyebrow"
            :heading="__('Bring your hiring team in')"
            :lead="__('Invite teammates with the roles they need. You can skip this step and invite them later.')"
            :icon="$panel['icon']" :panel-title="$panel['title']" :panel-text="$panel['text']">
            @include('organisations.onboarding.partials.server-errors')

            <ul class="nw-ob-results" data-invite-results aria-live="polite" @if (!session('inviteResults')) hidden @endif>
                @foreach (session('inviteResults', []) as $result)
                    <li class="{{ $result['success'] ? 'is-success' : 'is-error' }}">
                        <strong>{{ $result['email'] }}</strong><span>{{ $result['message'] }}</span>
                    </li>
                @endforeach
            </ul>

            <form id="onboarding-team-form" method="POST" action="{{ route('organisations.onboarding.invitations') }}"
                class="nw-ob-form" x-ref="inviteForm">
                @csrf
                <template x-for="(invitee, index) in invitees" :key="invitee.key">
                    <div class="nw-ob-invitee">
                        <div class="nw-field">
                            <label class="nw-label" :for="'invite-email-' + index">{{ __('Email address') }}</label>
                            <input class="nw-input" type="email" :id="'invite-email-' + index"
                                :name="'invitees[' + index + '][email]'" x-model="invitee.email"
                                autocomplete="email" placeholder="{{ __('name@company.com') }}" required>
                        </div>
                        <div class="nw-field">
                            <label class="nw-label" :for="'invite-role-' + index">{{ __('Organization role') }}</label>
                            <select class="nw-input" :id="'invite-role-' + index"
                                :name="'invitees[' + index + '][role]'" x-model="invitee.role" required>
                                @foreach ($roleOptions as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="nw-ob-icon-button"
                            @click="removeInvitee(index)" :disabled="invitees.length === 1"
                            aria-label="{{ __('Remove invitation') }}"><x-icon name="close" /></button>
                    </div>
                </template>
                <div>
                    <button type="button" class="nw-ob-button nw-ob-button--quiet nw-ob-button--small" @click="addInvitee()"
                        x-bind:disabled="invitees.length >= 10">
                        <x-icon name="plus" /> {{ __('Add another teammate') }}
                    </button>
                </div>
                <x-input-error :messages="$errors->get('invitees')" />
            </form>

            @include('organisations.onboarding.partials.actions', ['skip' => 'team', 'form' => 'onboarding-team-form', 'submitLabel' => __('Send invitations')])

            <x-slot:panel>
                <x-onboarding.panel-points :points="$panel['points']" />
            </x-slot:panel>
        </x-onboarding.step>
    @else
        <x-onboarding.step id="onboarding-finish" :eyebrow="__('All set')"
            :heading="__('Your hiring workspace is ready')"
            :lead="__('Your organization context and team permissions are in place. Choose where you want to go next.')"
            :icon="$panel['icon']" :panel-title="$panel['title']" :panel-text="$panel['text']">
            <div class="nw-ob-done">
                <span class="nw-ob-done__badge" aria-hidden="true"><x-icon name="check" /></span>
                <ul class="nw-ob-summary" aria-label="{{ __('Workspace summary') }}">
                    <li class="is-complete"><x-icon name="check-circle" /><span><strong>{{ $organization->name }}</strong> · {{ __('Organization workspace') }}</span></li>
                    @foreach ($steps as $step)
                        @continue(in_array($step, ['welcome', 'finish'], true))
                        @php $skipped = in_array($step, $progress->skipped_steps ?? [], true); @endphp
                        <li @class(['is-complete' => ! $skipped])>
                            <x-icon :name="$skipped ? 'clock' : 'check-circle'" />
                            <span>{{ $stepLabels[$step] ?? ucfirst($step) }} · {{ $skipped ? __('Skipped for now') : __('Done') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="nw-ob-actions">
                <form method="POST" action="{{ route('organisations.onboarding.back') }}">
                    @csrf
                    <button class="nw-ob-link" type="submit"><x-icon name="arrow-left" /> {{ __('Back') }}</button>
                </form>
                <form method="POST" action="{{ route('organisations.onboarding.finish') }}" class="nw-ob-actions__end">
                    @csrf
                    <button class="nw-ob-button nw-ob-button--quiet" type="submit" name="next_action" value="dashboard">
                        {{ __('Go to Dashboard') }}
                    </button>
                    @if ($canCreateJob)
                        <button class="nw-ob-button" type="submit" name="next_action" value="job" data-onboarding-primary>
                            {{ __('Create Your First Job') }} <x-icon name="arrow-right" />
                        </button>
                    @endif
                </form>
            </div>
        </x-onboarding.step>
    @endif
</div>
