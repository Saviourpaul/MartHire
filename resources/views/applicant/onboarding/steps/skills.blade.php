<form id="applicant-onboarding-skills-form" method="POST" action="{{ route('profile.skills.update') }}"
    class="nw-ob-form" data-onboarding-async x-data="onboardingSkills(@js($applicantProfile->skills->pluck('name')->values()))">
    @csrf
    @method('PATCH')
    <input type="hidden" name="skills" x-bind:value="skills.join(',')">
    <div class="nw-field">
        <label class="nw-label" for="skill-draft">{{ __('Skills') }}</label>
        <div class="nw-ob-tags" x-on:click="$refs.draft.focus()">
            <template x-for="(skill, index) in skills" :key="skill">
                <span class="nw-ob-tag">
                    <span x-text="skill"></span>
                    <button type="button" x-on:click.stop="remove(index)" x-bind:aria-label="@js(__('Remove')) + ' ' + skill"><x-icon name="close" /></button>
                </span>
            </template>
            <input id="skill-draft" x-ref="draft" x-model="draft" x-on:keydown="keydown($event)" x-on:blur="commit()"
                maxlength="80" autocomplete="off" aria-describedby="skill-hint"
                x-bind:placeholder="skills.length ? @js(__('Add another skill')) : @js(__('e.g. Excel, Customer service, Python'))">
        </div>
        <p class="nw-ob-hint" id="skill-hint">
            {{ __('Press Enter or type a comma after each skill.') }}
            <span x-text="skills.length + ' / 30'"></span>
        </p>
    </div>
</form>

@include('applicant.onboarding.partials.actions', ['form' => 'applicant-onboarding-skills-form'])
