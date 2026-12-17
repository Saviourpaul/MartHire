@component('mail::message')
{{-- Subject and body are written by organization users. Render them as
     escaped HTML on single lines so the Markdown parser never sees them:
     otherwise links, images (tracking pixels) and headings could be injected. --}}
<h1>{{ $subject }}</h1>

@if ($organizationName)
<p class="greeting">{{ $organizationName }}</p>
@endif

<div class="panel">
    <div class="panel-content">
        {!! str_replace(["\r\n", "\n", "\r"], '', nl2br(e($body))) !!}
    </div>
</div>

@if ($confirmUrl && $declineUrl)
<div class="button-group">
    <a href="{{ $confirmUrl }}" class="button button-success">{{ __('Confirm attendance') }}</a>
    <a href="{{ $declineUrl }}" class="button button-outline">{{ __('Decline invitation') }}</a>
</div>
<p class="sub text-center">{{ __('These personal response links expire when this invitation changes or its response window closes.') }}</p>
@endif

Thanks,<br>
The Marthire Team
@endcomponent