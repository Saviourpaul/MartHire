@use('App\Models\Job')
@use('App\Support\JobDescription')

<x-app-layout>
    <x-slot name="title">{{ $job->title }}</x-slot>
    <x-slot name="header">
        <h1 class="nw-heading">{{ $job->title }}</h1>
    </x-slot>
    <x-slot name="actions">
        <a class="nw-button nw-button--outline nw-button--small" href="{{ route('organisations.jobs.index') }}">
            <x-icon name="arrow-left" /> {{ __('All jobs') }}
        </a>
        @if ($job->isAcceptingApplications())
            <a class="nw-button nw-button--outline nw-button--small" href="{{ route('jobs.show', $job) }}" target="_blank" rel="noopener">
                <x-icon name="arrow-up-right" /> {{ __('View public page') }}
            </a>
        @endif
        @can('update', $job)
            @unless ($job->isSuspended())
                <a class="nw-button nw-button--outline nw-button--small" href="{{ route('organisations.jobs.edit', $job) }}">
                    <x-icon name="pencil" /> {{ __('Edit') }}
                </a>
            @endunless
        @endcan
        @can('close', $job)
            @unless ($job->isClosed() || $job->isSuspended())
                <form method="POST" action="{{ route('organisations.jobs.close', $job) }}" data-confirm="{{ __('Close this job to new applications? Existing applications will stay available.') }}" data-confirm-label="{{ __('Close job') }}" data-confirm-type="warning">
                    @csrf
                    <input type="hidden" name="confirm_closure" value="1">
                    <button type="submit" class="nw-button nw-button--outline nw-button--small">
                        <x-icon name="pause" /> {{ __('Close job') }}
                    </button>
                </form>
            @endunless
        @endcan
    </x-slot>

    @if ($errors->any())
        <div class="nw-notice nw-notice--error" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- Main Job Card --}}
    <article class="nw-job-card nw-job-card--detail">
        {{-- Header with logo, title, company, status --}}
        <header class="nw-job-card__header">
            <div class="nw-job-card__logo">
                @if ($job->logoUrl())
                    <img src="{{ $job->logoUrl() }}" alt="" width="76" height="76" class="nw-job-card__logo-image" loading="lazy">
                @else
                    <x-company-mark :company="$job->company" size="lg" />
                @endif
            </div>
            <div class="nw-job-card__identity">
                <p class="nw-job-card__company">{{ $job->company }}</p>
                <div class="nw-job-card__badges">
                    <x-status-badge :status="$job->status" class="nw-job-card__status" />
                    @if ($job->workplace_type)
                        <span class="nw-badge nw-badge--workplace">{{ $job->workplaceTypeLabel() }}</span>
                    @endif
                </div>
            </div>
        </header>

        {{-- Meta Grid --}}
        <div class="nw-job-card__meta-grid">
            @php
                $metaItems = [
                    ['icon' => 'map-pin', 'label' => __('Country'), 'value' => $country['name'] ?? $job->country_code, 'flag' => $country],
                    ['icon' => 'briefcase', 'label' => __('Employment type'), 'value' => Job::employmentTypeOptions()[$job->employment_type] ?? $job->employment_type],
                    ['icon' => 'folder', 'label' => __('Category'), 'value' => $job->category ?: '—'],
                    ['icon' => 'calendar', 'label' => __('Start date'), 'value' => $job->start_date?->format('j M Y')],
                    ['icon' => 'calendar-x', 'label' => __('Deadline'), 'value' => $job->due_date?->format('j M Y')],
                    ['icon' => 'users', 'label' => __('Applications'), 'value' => $job->applications_count ?? $job->applications()->count(), 'link' => route('organisations.candidates.index', ['job' => $job->slug])],
                    ['icon' => 'clock', 'label' => __('Posted'), 'value' => $job->created_at?->diffForHumans()],
                ];
            @endphp
            @foreach ($metaItems as $item)
                <div class="nw-job-card__meta-item">
                    <div class="nw-job-card__meta-icon">
                        <x-icon name="{{ $item['icon'] }}" />
                    </div>
                    <div class="nw-job-card__meta-content">
                        <dt class="nw-job-card__meta-label">{{ $item['label'] }}</dt>
                        <dd class="nw-job-card__meta-value">
                            @if ($item['icon'] === 'map-pin' && !empty($item['flag']))
                                <x-job-country :job="['country' => $item['value'], 'flag_url' => $item['flag']['flag_url'] ?? null, 'flag_emoji' => $item['flag']['flag_emoji'] ?? null]" />
                            @elseif (!empty($item['link']))
                                <a href="{{ $item['link'] }}" class="nw-link">{{ $item['value'] }}</a>
                            @else
                                {{ $item['value'] }}
                            @endif
                        </dd>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Identity verification reason (if applicable) --}}
        @if ($job->requires_identity_document && $job->identity_requirement_reason)
            <div class="nw-job-card__identity-reason">
                <x-icon name="shield" class="nw-job-card__identity-icon" />
                <div>
                    <strong>{{ __('Additional identity verification required') }}</strong>
                    <p>{{ $job->identity_requirement_reason }}</p>
                </div>
            </div>
        @endif

        {{-- Screening Questions Preview --}}
        @if ($job->screeningQuestions()->exists())
            <div class="nw-job-card__screening">
                <h3 class="nw-job-card__section-title">
                    <x-icon name="help-circle" /> {{ __('Screening questions') }}
                    <span class="nw-badge nw-badge--count">{{ $job->screeningQuestions()->count() }}</span>
                </h3>
                <ol class="nw-job-card__questions">
                    @foreach ($job->screeningQuestions as $question)
                        <li class="nw-job-card__question">
                            <span class="nw-job-card__question-number">{{ $loop->iteration }}.</span>
                            <div class="nw-job-card__question-content">
                                <strong>{{ $question->prompt }}</strong>
                                <span class="nw-badge nw-badge--type">{{ $question->type->label() }}</span>
                                @if (in_array($question->type->value, ['single_select', 'multi_select']) && $question->options)
                                    <ul class="nw-job-card__options">
                                        @foreach ($question->options as $option)
                                            <li>{{ $option }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </article>

    {{-- Description Panel --}}
    <section class="nw-panel nw-job-card__description">
        <header class="nw-panel__head">
            <h2>{{ __('Job description') }}</h2>
        </header>
        <div class="nw-rich-content nw-job-card__content">
            {!! app(JobDescription::class)->toHtml($job->description) !!}
        </div>
    </section>

    {{-- Hiring Team Section --}}
    @can('manageTeam', $job)
        <section class="nw-panel nw-job-team" aria-labelledby="job-team-heading">
            <header class="nw-panel__head">
                <div>
                    <h2 id="job-team-heading">{{ __('Hiring team') }}</h2>
                    <p>{{ __('Choose which active organization members can access this job.') }}</p>
                </div>
                <a class="nw-link nw-link--small" href="{{ route('organisations.team.index') }}">{{ __('Manage organization team') }}</a>
            </header>

            @if ($availableTeamMembers->isEmpty())
                <div class="nw-empty nw-job-team__empty">
                    <x-icon name="users" class="nw-empty__icon" />
                    <p>{{ __('There are no active teammates to assign yet.') }}</p>
                    <a class="nw-button nw-button--outline nw-button--small" href="{{ route('organisations.team.index') }}">{{ __('Invite a teammate') }}</a>
                </div>
            @else
                <form method="POST" action="{{ route('organisations.jobs.team.update', $job) }}" class="nw-job-team__form">
                    @csrf
                    @method('PATCH')

                    <fieldset class="nw-job-team__list">
                        <legend class="nw-sr-only">{{ __('Assign organization members to this job') }}</legend>
                        @foreach ($availableTeamMembers as $member)
                            <label class="nw-job-team__member">
                                <input class="nw-checkbox" type="checkbox" name="user_ids[]" value="{{ $member->user_id }}" @checked(in_array($member->user_id, $assignedUserIds, true))>
                                <span class="nw-job-team__identity">
                                    <strong>{{ trim($member->user->first_name.' '.$member->user->last_name) ?: $member->user->email }}</strong>
                                    <small>{{ $member->user->email }}</small>
                                </span>
                                <span class="nw-job-team__role">{{ $member->role->label() }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    @error('user_ids') <p class="nw-field__error" role="alert">{{ $message }}</p> @enderror
                    @error('user_ids.*') <p class="nw-field__error" role="alert">{{ $message }}</p> @enderror

                    <div class="nw-job-team__actions">
                        <span class="nw-hint">{{ __('Unselected teammates will lose access to this job.') }}</span>
                        <button type="submit" class="nw-button nw-button--primary">{{ __('Save hiring team') }}</button>
                    </div>
                </form>
            @endif
        </section>
    @endcan
</x-app-layout>