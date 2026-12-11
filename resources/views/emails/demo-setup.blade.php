@component('mail::message')
# Your Marthire organization account is approved

<p class="greeting">Hello {{ $contactName }},</p>

<p>Marthire has approved the request for <strong>{{ $companyName }}</strong>.</p>

<p>Use the secure link below to create your organization account and start setup.</p>

@component('mail::button', ['url' => $url, 'color' => 'primary'])
Set up your Marthire account
@endcomponent

<p class="sub">This single-use link expires in {{ $expiresInDays }} days. If you did not request this, you can ignore this message.</p>

Thanks,<br>
The Marthire Team
@endcomponent