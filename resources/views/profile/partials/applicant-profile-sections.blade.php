



<section id="contact-information" class="nw-panel nw-profile-card">
    @include('profile.partials.update-profile-information-form')
</section>

<section id="employment" class="nw-panel nw-profile-card">
    <header class="nw-panel-heading"><span class="nw-eyebrow">{{ __('Your experience') }}</span><h2>{{ __('Employment') }}</h2><p>{{ __('Add your recent roles and responsibilities.') }}</p></header>
    @foreach ($applicantProfile->employments as $employment)
        <x-disclosure :summary="\Illuminate\Support\HtmlString::from('<strong>' . e($employment->title) . '</strong><span>' . e($employment->company) . ($employment->is_current ? ' · ' . __('Current') : '') . '</span>')" class="nw-disclosure--borderless">
            <form method="POST" action="{{ route('profile.employments.update', $employment) }}" class="nw-settings-form">
                @csrf @method('PATCH')
                @include('profile.partials.employment-fields', ['employment' => $employment])
                <div class="nw-settings-form__actions"><button class="nw-button nw-button--primary" type="submit">{{ __('Save employment') }}</button></div>
            </form>
            <form method="POST" action="{{ route('profile.employments.destroy', $employment) }}" class="nw-profile-remove-form">
                @csrf @method('DELETE')
                <button class="nw-link nw-link--danger" type="submit">{{ __('Remove role') }}</button>
            </form>
        </x-disclosure>
    @endforeach
    <x-disclosure summary="{{ __('Add details') }}" class="nw-disclosure--borderless">
        <form method="POST" action="{{ route('profile.employments.store') }}" class="nw-settings-form">
            @csrf
            @include('profile.partials.employment-fields', ['employment' => null])
            <div class="nw-settings-form__actions"><button class="nw-button nw-button--primary" type="submit">{{ __('Add employment') }}</button></div>
        </form>
    </x-disclosure>
</section>

<section id="education" class="nw-panel nw-profile-card">
    <header class="nw-panel-heading"><span class="nw-eyebrow">{{ __('Learning and qualifications') }}</span><h2>{{ __('Education') }}</h2><p>{{ __('Add schools, degrees, and other qualifications.') }}</p></header>
    @foreach ($applicantProfile->educations as $education)
        <x-disclosure :summary="\Illuminate\Support\HtmlString::from('<strong>' . e($education->qualification) . '</strong><span>' . e($education->institution) . '</span>')" class="nw-disclosure--borderless">
            <form method="POST" action="{{ route('profile.education.update', $education) }}" class="nw-settings-form">
                @csrf @method('PATCH')
                @include('profile.partials.education-fields', ['education' => $education])
                <div class="nw-settings-form__actions"><button class="nw-button nw-button--primary" type="submit">{{ __('Save education') }}</button></div>
            </form>
            <form method="POST" action="{{ route('profile.education.destroy', $education) }}" class="nw-profile-remove-form">
                @csrf @method('DELETE')
                <button class="nw-link nw-link--danger" type="submit">{{ __('Remove education') }}</button>
            </form>
        </x-disclosure>
    @endforeach
    <x-disclosure summary="{{ __('Add details') }}" class="nw-disclosure--borderless">
        <form method="POST" action="{{ route('profile.education.store') }}" class="nw-settings-form">
            @csrf
            @include('profile.partials.education-fields', ['education' => null])
            <div class="nw-settings-form__actions"><button class="nw-button nw-button--primary" type="submit">{{ __('Add education') }}</button></div>
        </form>
    </x-disclosure>
</section>

<section id="skills" class="nw-panel nw-profile-card">
    <header class="nw-panel-heading"><span class="nw-eyebrow">{{ __('What you do well') }}</span><h2>{{ __('Skills') }}</h2><p>{{ __('Add the skills you want employers to notice.') }}</p></header>
    <form method="POST" action="{{ route('profile.skills.update') }}" class="nw-settings-form">
        @csrf @method('PATCH')
        <div class="nw-field"><label class="nw-label" for="skills">{{ __('Skills') }}</label>
            <input class="nw-input" id="skills" name="skills" type="text" value="{{ old('skills', $applicantProfile->skills->pluck('name')->implode(', ')) }}" placeholder="{{ __('e.g. Project management, Laravel, Data analysis') }}">
            <p class="nw-hint">{{ __('Separate skills with commas. Add up to 30.') }}</p>
            @error('skills') <p class="nw-field__error">{{ $message }}</p> @enderror
            @error('skills.*') <p class="nw-field__error">{{ $message }}</p> @enderror
        </div>
        <div class="nw-settings-form__actions"><button class="nw-button nw-button--primary" type="submit">{{ __('Save skills') }}</button></div>
    </form>
</section>

<section id="online-profiles" class="nw-panel nw-profile-card">
    <header class="nw-panel-heading"><span class="nw-eyebrow">{{ __('Find you online') }}</span><h2>{{ __('Online profiles') }}</h2><p>{{ __('Add professional pages you want to share.') }}</p></header>
    <form method="POST" action="{{ route('profile.details.update') }}" class="nw-settings-form">
        @csrf @method('PATCH')
        <input type="hidden" name="professional_headline" value="{{ $applicantProfile->professional_headline }}">
        <input type="hidden" name="about" value="{{ $applicantProfile->about }}">
        @foreach (['linkedin' => 'LinkedIn', 'github' => 'GitHub', 'website' => __('Website')] as $platform => $label)
            <div class="nw-field"><label class="nw-label" for="profile_link_{{ $platform }}">{{ $label }}</label>
                <input class="nw-input" id="profile_link_{{ $platform }}" name="links[{{ $platform }}]" type="url" value="{{ old('links.'.$platform, $applicantProfile->links->firstWhere('platform', $platform)?->url) }}" placeholder="https://">
                @error('links.'.$platform) <p class="nw-field__error">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <div class="nw-settings-form__actions"><button class="nw-button nw-button--primary" type="submit">{{ __('Save online profiles') }}</button></div>
    </form>
</section>

@include('settings.partials.candidate-job-preferences-form', ['returnTo' => 'profile'])
