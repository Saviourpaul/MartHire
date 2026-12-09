<x-layout
    :title="__('Services')"
    :description="__('Explore Marthire tools for organizing vacancies, reviewing applications, coordinating interviews and keeping hiring decisions clear.')"
>
    <div class="nw-services-page">
        <section class="nw-services-hero" aria-labelledby="services-title">
            <div class="nw-container nw-services-hero__grid">
                <div class="nw-services-hero__copy">
                    <h1 id="services-title">{{ __('Bring every hiring step into clear view.') }}</h1>
                    <p class="nw-copy">{{ __('From the first vacancy to interviews and final decisions, Marthire keeps your team’s recruitment work in one organized workspace.') }}</p>
                    <div class="nw-services-hero__actions">
                        <a class="nw-button nw-button--primary" href="{{ route('organization-demo.create') }}">{{ __('Request a demo') }} <x-icon name="arrow-up-right" /></a>
                        <a class="nw-link" href="{{ route('how-it-works') }}">{{ __('See how it works') }} <x-icon name="arrow-right" /></a>
                    </div>
                </div>
                <figure class="nw-services-hero__visual">
                    <img src="{{ asset('asset/marthire/public/recruitment-team.jpeg') }}" width="1800" height="1200" fetchpriority="high" alt="Two professionals in Lagos reviewing work together on a laptop">
                    <figcaption>{{ __('A shared view helps hiring teams stay connected.') }}</figcaption>
                </figure>
            </div>
        </section>

        <section class="nw-services-overview" aria-labelledby="services-overview-title">
            <div class="nw-container nw-services-overview__grid">
                <div class="nw-services-overview__intro">
                    <h2 id="services-overview-title">{{ __('Practical support for the full hiring journey.') }}</h2>
                    <p class="nw-copy">{{ __('Keep the details, conversations and decisions for each role together, so your team can see what needs attention and what happens next.') }}</p>
                    <a class="nw-link" href="{{ route('how-it-works') }}">{{ __('Explore the hiring journey') }} <x-icon name="arrow-right" /></a>
                </div>
                <ol class="nw-services-list">
                    <li>
                        <span class="nw-services-list__number" aria-hidden="true">01</span>
                        <div><h3>{{ __('Set up and publish vacancies') }}</h3><p>{{ __('Create a role with its requirements, location and application details, then publish it when your team is ready to receive candidates.') }}</p></div>
                    </li>
                    <li>
                        <span class="nw-services-list__number" aria-hidden="true">02</span>
                        <div><h3>{{ __('Keep applications organized') }}</h3><p>{{ __('Review candidate details and supporting documents together, connected to the vacancy they belong to.') }}</p></div>
                    </li>
                    <li>
                        <span class="nw-services-list__number" aria-hidden="true">03</span>
                        <div><h3>{{ __('Screen and shortlist together') }}</h3><p>{{ __('Move candidates through clear stages and keep the context behind each progression with the application.') }}</p></div>
                    </li>
                    <li>
                        <span class="nw-services-list__number" aria-hidden="true">04</span>
                        <div><h3>{{ __('Coordinate interviews and decisions') }}</h3><p>{{ __('Share interview arrangements, follow candidate responses and record the outcome before closing the role.') }}</p></div>
                    </li>
                </ol>
            </div>
        </section>

        <section class="nw-container nw-services-candidates" aria-labelledby="services-candidates-title">
            <figure class="nw-services-candidates__visual">
                <img src="{{ asset('asset/marthire/public/candidate-video-call.jpeg') }}" width="1600" height="900" loading="lazy" decoding="async" alt="A professional speaking with a colleague over a laptop video call">
                <figcaption>{{ __('Illustrative image of a remote work conversation.') }}</figcaption>
            </figure>
            <div class="nw-services-candidates__copy">
                <h2 id="services-candidates-title">{{ __('A clearer experience for candidates, too.') }}</h2>
                <p class="nw-copy">{{ __('Job seekers can find published opportunities, apply through a guided process and follow their application from their account.') }}</p>
                <a class="nw-button nw-button--secondary" href="{{ route('workable-jobs.index') }}">{{ __('Browse open roles') }} <x-icon name="arrow-right" /></a>
            </div>
        </section>

        <section class="nw-cta" aria-labelledby="services-cta-title">
            <div class="nw-container nw-cta__inner">
                <div><h2 id="services-cta-title" class="nw-heading">{{ __('Make every next step clearer.') }}</h2><p>{{ __('See how Marthire can support your organization’s recruitment process.') }}</p></div>
                <a class="nw-button nw-button--light" href="{{ route('organization-demo.create') }}">{{ __('Request a demo') }} <x-icon name="arrow-up-right" /></a>
            </div>
        </section>
    </div>
</x-layout>
