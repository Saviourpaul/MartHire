@php
    $countryCode = $user->country_code ?? '';
    $state = $user->state ?? '';
    $city = $user->city ?? '';
    $countryName = collect($countries)->firstWhere('value', $countryCode)['label'] ?? '';
@endphp
<form id="applicant-onboarding-personal-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
    class="nw-ob-form" data-onboarding-async
    x-data="locationSelector({
        countries: @js($countries),
        countryCode: @js($countryCode),
        state: @js($state),
        city: @js($city),
        preloadedStates: @js($state !== '' ? [['value' => $state, 'label' => $state]] : []),
        preloadedCities: @js($city !== '' ? [['value' => $city, 'label' => $city]] : []),
        statesUrl: @js(route('locations.states')),
        citiesUrl: @js(route('locations.cities')),
        nigeriaUsesLga: false,
        statesErrorMessage: @js(__('We could not load the states. Please try again.')),
        citiesErrorMessage: @js(__('We could not load the cities. Please try again.')),
    })">
    @csrf
    @method('PATCH')
    <input type="hidden" name="email" value="{{ $user->email }}">

    <x-avatar-upload :user="$user" :required="blank($user->profile_image_path)" :types="['jpg', 'jpeg', 'png', 'webp', 'gif']"
        :max-bytes="2097152" :hint="__('JPG, PNG, WEBP or GIF. Up to 2 MB.')" />

    <div class="nw-ob-grid">
        <div class="nw-field">
            <label class="nw-label" for="first_name">{{ __('First name') }}</label>
            <input class="nw-input" id="first_name" name="first_name" value="{{ $user->first_name }}" required maxlength="255" autocomplete="given-name">
        </div>
        <div class="nw-field">
            <label class="nw-label" for="last_name">{{ __('Last name') }}</label>
            <input class="nw-input" id="last_name" name="last_name" value="{{ $user->last_name }}" required maxlength="255" autocomplete="family-name">
        </div>
        <div class="nw-field">
            <label class="nw-label" for="phone">{{ __('Phone number') }}</label>
            <x-phone-input id="phone" name="phone" :value="$user->phone" :required="true" />
        </div>
        <div class="nw-field">
            <label class="nw-label" for="date_of_birth">{{ __('Date of birth') }}</label>
            <input class="nw-input" id="date_of_birth" name="date_of_birth" type="date" required
                value="{{ $user->date_of_birth?->format('Y-m-d') }}" max="{{ now()->subDay()->format('Y-m-d') }}" autocomplete="bday">
        </div>
        <div class="nw-field is-full">
            <label class="nw-label" for="address">{{ __('Address') }}</label>
            <input class="nw-input" id="address" name="address" value="{{ $user->address }}" required maxlength="255" autocomplete="street-address">
        </div>
    </div>

    <div class="nw-ob-grid nw-ob-grid--3">
        <div class="nw-field">
            <label class="nw-label" for="country_code">{{ __('Country') }}</label>
            <select id="country_code" class="nw-input" name="country_code" x-model="countryCode" x-on:change="loadStates()" required>
                <option value="">{{ __('Select a country') }}</option>
                @foreach ($countries as $country)
                    <option value="{{ $country['value'] }}" @selected($countryCode === $country['value'])>{{ $country['label'] }}</option>
                @endforeach
            </select>
            <input type="hidden" name="country" value="{{ $countryName }}" :value="countryName()">
        </div>
        <div class="nw-field">
            <label class="nw-label" for="state" x-bind:for="stateManual ? 'state-manual' : 'state'">{{ __('State') }}</label>
            <select id="state" class="nw-input" name="state" x-model="state" x-on:change="loadCities()" x-show="!stateManual"
                x-bind:disabled="stateManual || !countryCode || loadingStates" :required="!!countryCode">
                <option value="" x-text="loadingStates ? @js(__('Loading…')) : @js(__('Select a state'))"></option>
                <template x-for="option in states" :key="option.value">
                    <option :value="option.value" x-text="option.label" x-bind:selected="option.value === state"></option>
                </template>
            </select>
            <input id="state-manual" name="state" type="text" class="nw-input" maxlength="255" autocomplete="address-level1" disabled
                x-model="state" x-on:change="loadCities()" x-show="stateManual" x-bind:disabled="!stateManual || !countryCode || loadingStates" x-cloak>
        </div>
        <div class="nw-field">
            <label class="nw-label" for="city" x-bind:for="cityManual ? 'city-manual' : 'city'">{{ __('City or town') }}</label>
            <select id="city" class="nw-input" name="city" x-model="city" x-show="!cityManual"
                x-bind:disabled="cityManual || !state || loadingCities" :required="!!state">
                <option value="">{{ __('Select a city') }}</option>
                <template x-for="option in cities" :key="option.value">
                    <option :value="option.value" x-text="option.label" x-bind:selected="option.value === city"></option>
                </template>
            </select>
            <input id="city-manual" name="city" type="text" class="nw-input" maxlength="255" autocomplete="address-level2" disabled
                x-model="city" x-show="cityManual" x-bind:disabled="!cityManual || !state || loadingCities" x-cloak>
        </div>
    </div>

    <div class="nw-ob-feedback" role="alert" x-show="locationError" x-cloak>
        <p x-text="locationError"></p>
        <button type="button" class="nw-ob-link" x-show="statesError" x-on:click="loadStates(true)" x-bind:disabled="loadingStates">{{ __('Retry states') }}</button>
        <button type="button" class="nw-ob-link" x-show="citiesError" x-on:click="loadCities(true)" x-bind:disabled="loadingCities || !state">{{ __('Retry cities') }}</button>
    </div>
</form>

@include('applicant.onboarding.partials.actions', ['form' => 'applicant-onboarding-personal-form', 'skipLabel' => __('Finish later')])
