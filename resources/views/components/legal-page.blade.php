@props([
    'title',
    'intro',
    'sections' => [],
])

<article class="nw-legal" aria-labelledby="legal-heading">
    <div class="nw-container">
        <header class="nw-legal__header">
            <h1 id="legal-heading">{{ $title }}</h1>
            <p class="nw-legal__intro">{{ $intro }}</p>
            <p class="nw-legal__updated">
                <span>{{ __('Effective and last updated') }}</span>
                <time datetime="2026-11-28">{{ __('28 November 2026') }}</time>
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
