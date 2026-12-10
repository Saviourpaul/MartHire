@component('mail::message')
# Invitation to join {{ $organizationName }}

<p class="greeting">Hello {{ $firstName }},</p>

<p>You have been invited to join <strong>{{ $organizationName }}</strong> as <strong>{{ $roleLabel }}</strong>.</p>

@component('mail::button', ['url' => $actionUrl, 'color' => 'primary'])
Review invitation
@endcomponent

<p class="sub">This invitation expires on {{ $expiresAt }}. It can only be used with the invited email address.</p>

<p class="sub">Review the invitation to accept or decline it.</p>

Thanks,<br>
The Marthire Team
@endcomponent