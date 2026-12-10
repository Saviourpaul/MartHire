@component('mail::message')
# {{ $subject }}

<p class="greeting">{{ $greeting }}</p>

@foreach ($lines as $line)
<p>{{ $line }}</p>
@endforeach

@if (isset($actionLabel) && isset($actionUrl))
@component('mail::button', ['url' => $actionUrl, 'color' => 'primary'])
{{ $actionLabel }}
@endcomponent
@endif

<p>Thanks,<br>The Marthire Team</p>
@endcomponent