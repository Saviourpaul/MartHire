<form id="applicant-onboarding-resume-form" method="POST" action="{{ route('profile.resume.store') }}" enctype="multipart/form-data"
    class="nw-ob-form" data-onboarding-async x-data="onboardingFile()">
    @csrf
    @if ($hasResume)
        <div class="nw-ob-file">
            <x-icon name="file" />
            <span><strong>{{ $applicantProfile->resume_original_name ?: __('Saved résumé') }}</strong><br><small class="nw-ob-hint">{{ __('Saved to your profile. Choose a new file below to replace it.') }}</small></span>
        </div>
    @endif

    <input id="applicant-resume" name="resume" type="file" x-ref="file" class="nw-sr-only nw-ob-drop-input"
        accept=".pdf,.doc,.docx,.rtf,.txt,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/rtf,text/plain"
        aria-describedby="applicant-resume-hint" @required(! $hasResume) x-on:change="pick($event)">
    <label class="nw-ob-drop" for="applicant-resume" x-bind:class="{ 'is-dragging': dragging }"
        x-on:dragover.prevent="dragging = true" x-on:dragleave="dragging = false" x-on:drop.prevent="drop($event)">
        <span class="nw-ob-drop__icon" aria-hidden="true"><x-icon name="upload" /></span>
        <strong x-text="fileName || @js($hasResume ? __('Choose a different file') : __('Choose a file or drag it here'))"></strong>
        <span class="nw-ob-hint" id="applicant-resume-hint">{{ __('PDF, DOC, DOCX, RTF, or TXT. Up to 10 MB.') }}</span>
    </label>

    <div class="nw-ob-actions">
        <div class="nw-ob-actions__end">
            <a class="nw-ob-button nw-ob-button--quiet" href="{{ $nextUrl }}" x-show="!fileName">{{ $hasResume ? __('Keep current résumé') : __('Skip for now') }}</a>
            <button type="submit" class="nw-ob-button" data-onboarding-primary x-show="fileName || {{ $hasResume ? 'false' : 'true' }}">
                {{ __('Upload and continue') }} <x-icon name="arrow-right" />
            </button>
        </div>
    </div>
</form>
