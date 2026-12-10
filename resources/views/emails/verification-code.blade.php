@component('mail::message')
# Verify your email

Use this code to verify your email address and finish signing in:

<div style="text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;margin:32px 0;padding:24px;background:#f4f6f5;border-radius:10px;font-family:'SF Mono',Monaco,'Courier New',monospace;color:#032a5e;">
    {{ $code }}
</div>

<p class="sub">This code expires in {{ $minutes }} minutes.</p>

<p class="sub">If you did not request this code, you can safely ignore this email.</p>

Thanks,<br>
The Marthire Team
@endcomponent