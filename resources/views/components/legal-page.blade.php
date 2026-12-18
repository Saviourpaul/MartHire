@props([
    'title',
    'intro',
    'sections' => [],
    // Each page keeps its own effective date (Y-m-d).
    'updated' => '2026-11-28',
])

<article class="nw-legal" aria-labelledby="legal-heading">
    <div class="nw-container">
        <header class="nw-legal__header">
            <h1 id="legal-heading">{{ $title }}</h1>
            <p class="nw-legal__intro">{{ $intro }}</p>
            <p class="nw-legal__updated">
                <span>{{ __('Effective and last updated') }}</span>
                <time datetime="{{ $updated }}">{{ \Illuminate\Support\Carbon::parse($updated)->format('j F Y') }}</time>
            </p>
        </header>

        <div class="nw-legal__layout">
            <aside class="nw-legal__aside">
                <nav aria-label="{{ __('On this page') }}">
                    <h2>{{ __('On this page') }}</h2>
                    <ol>
                        @foreach ($sections as $section)
                            <li><a href="#{{ $section['id'] }}">{{ $section['title'] }}</a></li>
                        @endforeach
                    </ol>
                </nav>
            </aside>

            <div class="nw-legal__content">
                {{ $slot }}
            </div>
        </div>
    </div>
</article>
