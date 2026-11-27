<header class="nw-onboarding-v2-hero" aria-labelledby="onboarding-hero-title">
    <img class="nw-onboarding-v2-hero__image"
        src="{{ $story['heroImage'] }}?auto=format&amp;fit=crop&amp;crop=faces&amp;w=1280&amp;q=80"
        srcset="{{ $story['heroImage'] }}?auto=format&amp;fit=crop&amp;crop=faces&amp;w=640&amp;q=80 640w, {{ $story['heroImage'] }}?auto=format&amp;fit=crop&amp;crop=faces&amp;w=1280&amp;q=80 1280w"
        sizes="(max-width: 672px) calc(100vw - 32px), 640px"
        alt=""
        width="1280"
        height="480"
        fetchpriority="{{ $currentStep === 'welcome' ? 'high' : 'auto' }}"
        decoding="async"
        loading="{{ $currentStep === 'welcome' ? 'eager' : 'lazy' }}">
    <div class="nw-onboarding-v2-hero__overlay">
        <div class="nw-onboarding-v2-hero__content">
            <h1 id="onboarding-hero-title" class="nw-onboarding-v2-hero__title" data-onboarding-story-title>{{ $story['title'] }}</h1>
            <p class="nw-onboarding-v2-hero__description" data-onboarding-story-description>{{ $story['description'] }}</p>
        </div>
    </div>
</header>
