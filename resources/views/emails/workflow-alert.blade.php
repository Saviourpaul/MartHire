@component('mail::message')
# {{ $title }}

<div class="card">
    <p>{{ $alertMessage }}</p>
</div>

@if ($actionUrl)
@component('mail::button', ['url' => $actionUrl, 'color' => 'primary'])
View Details
@endcomponent
@endif

Thanks,<br>
The Marthire Team
@endcomponent