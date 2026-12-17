{{--
    A real Marthire screen inside a browser or phone frame. Images are captured
    from the fictional showcase workspace by scripts/capture-showcase-screenshots.cjs
    and live in public/asset/marthire/how-it-works/app/<name>-<width>.webp.
--}}
@props([
    'name',
    'alt',
    'label' => null,
    'device' => 'browser',
    'sizes' => null,
    'loading' => 'lazy',
])

@php
    $phone = $device === 'phone';
    [$small, $large, $height] = $phone ? [390, 780, 844] : [800, 1600, 500];
    $src = fn (int $width) => asset("asset/marthire/how-it-works/app/{$name}-{$width}.webp");
    $sizes ??= $phone
        ? '(max-width: 767px) 132px, 172px'
        : '(max-width: 767px) calc(100vw - 72px), (max-width: 991px) min(650px, calc(100vw - 120px)), 600px';
@endphp

<div {{ $attributes->class(['nw-shot', 'nw-shot--'.$device]) }}>
    @unless ($phone)
        <div class="nw-shot__bar" aria-hidden="true">
            <span class="nw-shot__dots"><i></i><i></i><i></i></span>
            @if ($label)
                <span class="nw-shot__address">{{ $label }}</span>
            @endif
        </div>
    @endunless
    <img class="nw-shot__image"
        src="{{ $src($small) }}"
        srcset="{{ $src($small) }} {{ $small }}w, {{ $src($large) }} {{ $large }}w"
        sizes="{{ $sizes }}"
        width="{{ $small }}" height="{{ $height }}"
        alt="{{ $alt }}" loading="{{ $loading }}" decoding="async">
</div>
