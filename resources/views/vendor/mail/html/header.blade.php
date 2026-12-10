@props(['url'])
<tr>
    <td class="header">
        <a href="{{ $url ?? config('app.url') }}" style="display: inline-block; text-decoration: none;">
            @if (config('mail.logo'))
                <img src="{{ config('mail.logo') }}" class="logo" alt="{{ config('app.name') }} Logo" style="border: none; outline: none; text-decoration: none; height: auto; max-height: 60px; max-width: 180px; width: auto; margin: 0 auto 16px; display: block;" />
            @else
                <span class="logo-fallback">{{ config('app.name') }}</span>
            @endif
        </a>
    </td>
</tr>