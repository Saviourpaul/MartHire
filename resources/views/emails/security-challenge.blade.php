@component('mail::message')
# Security code

<p>{{ $greeting }}</p>

<p>Use this code to {{ $purposeLabel }}:</p>

<div style="text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;margin:32px 0;padding:24px;background:#f4f6f5;border-radius:10px;font-family:'SF Mono',Monaco,'Courier New',monospace;color:#032a5e;">
    {{ $code }}
</div>

<p class="sub">This code expires in 15 minutes and works only for this action on your current device.</p>

<p class="sub">If you did not request this action, do not share the code.</p>

Thanks,<br>
The Marthire Team
@endcomponent