@component('mail::message')
# Welcome to Marthire!

Your email is verified and your account is ready to go.

@component('mail::button', ['url' => $dashboardUrl, 'color' => 'primary'])
Go to your dashboard
@endcomponent

If you have any questions, just reply to this email — we're happy to help.

Thanks,<br>
The Marthire Team
@endcomponent