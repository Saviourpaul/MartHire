@component('mail::message')
# {{ $subject }}

@if ($organizationName)
<p class="greeting">{{ $organizationName }}</p>
@endif

<div class="panel">
    <div class="panel-content">
        {{ $body }}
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