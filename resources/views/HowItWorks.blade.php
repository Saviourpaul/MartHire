@php
    $features = [
        [
            'title' => __('Build a structured workflow'),
            'eyebrow' => __('Start with clarity'),
            'description' => __('Bring your vacancies, job requirements and hiring stages into one workspace. Set out the role, choose its country and publish when your team is ready to receive applications.'),
            'shot' => 'job-setup', 'label' => __('Marthire · Post a job'),
            'alt' => __('The Marthire Post a job form, filled in for a Logistics Data Analyst role in Kenya with a hybrid workplace.'),
            'caption' => __('Posting a vacancy in the organization workspace.'),
            'link' => '#hiring-process', 'action' => __('Explore the workflow'),
        ],
        [
            'title' => __('Centralize every application'),
            'eyebrow' => __('One candidate record'),
            'description' => __('Keep application details and supporting documents together. Your team can review a candidate, preview their files and follow their progress without piecing information together across spreadsheets and email.'),
            'shot' => 'candidates', 'label' => __('Marthire · Candidates'),
            'alt' => __('The Marthire Candidates list showing applicants, the role each applied for, their pipeline stage and application date.'),
            'caption' => __('Every application in one candidate list, filterable by stage and job.'),
            'link' => '#process-review', 'action' => __('See how candidates are reviewed'),
        ],
        [
            'title' => __('Guide candidates forward'),
            'eyebrow' => __('Keep the next step clear'),
            'description' => __('Move from screening to shortlisting and interviews with a shared view of each application. Connect interview arrangements, candidate responses and recorded decisions so your team knows what happens next.'),
            'shot' => 'candidate-review', 'label' => __('Marthire · Candidate review'),
            'alt' => __('The Marthire Candidate review screen with the hiring progress tracker at the Interview stage and the applicant’s details.'),
            'caption' => __('Candidate review keeps progress, details and the next action together.'),
            'link' => '#process-interviews', 'action' => __('Explore interview coordination'),
        ],
    ];
    $steps = [
        [
            'id' => 'process-applications', 'title' => __('Receive and organize applications'),
            'description' => __('Publish your vacancy and give applicants a clear way to apply. Their submitted details and documents stay connected to the right job, ready for your hiring team to review.'),
            'shot' => 'dashboard', 'label' => __('Marthire · Dashboard'),
            'alt' => __('The Marthire organization dashboard with open jobs, applicants and the most recent applications.'),
            'inset' => ['shot' => 'seeker-dashboard', 'alt' => __('The job seeker dashboard on a phone, listing submitted applications and their status.')],
            'caption' => __('The hiring team’s dashboard, and the job seeker’s view of the same applications.'),
        ],
        [
            'id' => 'process-review', 'title' => __('Review and shortlist'),
            'description' => __('Read the application and preview supporting files in the candidate workspace. Add context to stage changes and move suitable candidates into your shortlist.'),
            'shot' => 'shortlist', 'label' => __('Marthire · Candidates · Shortlisted'),
            'alt' => __('The Marthire Candidates list filtered to the Shortlisted stage.'),
            'caption' => __('The shortlist, one filter away.'),
        ],
        [
            'id' => 'process-interviews', 'title' => __('Coordinate interviews and decisions'),
            'description' => __('Schedule the conversation, share the arrangements and track the candidate’s response. Mark the interview completed before an authorized team member confirms the candidate as hired.'),
            'shot' => 'interview-schedule', 'label' => __('Marthire · Schedule interview'),
            'alt' => __('The Marthire Schedule interview form with an online Google Meet interview, time, contact and candidate instructions.'),
            'caption' => __('Scheduling sends the candidate an invitation they can confirm.'),
        ],
        [
            'id' => 'process-decisions', 'title' => __('Confirm the hire and close the role'),
            'description' => __('Record the hiring decision and close the vacancy when recruitment is complete. Keep the application, interview details and activity history together for a clear record of the process.'),
            'shot' => 'hire-confirmed', 'label' => __('Marthire · Candidate review'),
            'alt' => __('The Marthire Candidate review screen for a hired candidate, with every hiring stage marked complete.'),
            'caption' => __('A confirmed hire, with every stage recorded.'),
        ],
    ];
@endphp

<x-layout :title="__('How it works')" :description="__('See how Marthire connects vacancies, applications, document review, interviews and hiring decisions in one recruitment workspace.')">
    <div class="nw-how">
        <section class="nw-how-hero" aria-labelledby="how-title">
            <div class="nw-container">
                <p class="nw-eyebrow">{{ __('From vacancy to decision') }}</p>
                <h1 id="how-title">{{ __('How Marthire') }}<br><em>{{ __('works.') }}</em></h1>
                <p class="nw-copy">{{ __('A clearer recruitment journey for African government institutions, businesses and international organizations. Keep every stage connected, from the first application to your final decision.') }}</p>
                <a class="nw-link" href="#hiring-process">{{ __('Follow the hiring journey') }} <x-icon name="arrow-down" /></a>
            </div>
        </section>

        <section class="nw-container nw-how-features" aria-label="{{ __('A connected recruitment workspace') }}">
            @foreach ($features as $feature)
                <article class="nw-how-feature{{ $loop->even ? ' nw-how-feature--reverse' : '' }}" aria-labelledby="how-feature-{{ $loop->iteration }}">
                    <div class="nw-how-feature__copy">
                        <p class="nw-eyebrow">{{ $feature['eyebrow'] }}</p>
                        <h2 id="how-feature-{{ $loop->iteration }}" class="nw-heading">{{ $feature['title'] }}</h2>
                        <p class="nw-copy">{{ $feature['description'] }}</p>
                        <a class="nw-button nw-button--primary" href="{{ $feature['link'] }}">{{ $feature['action'] }} <x-icon name="arrow-right" /></a>
                    </div>
                    <figure class="nw-how-feature__visual">
                        <x-app-screenshot :name="$feature['shot']" :label="$feature['label']" :alt="$feature['alt']" />
                        <figcaption>{{ $feature['caption'] }} <span>{{ __('Shown with sample data.') }}</span></figcaption>
                    </figure>
                </article>
            @endforeach
        </section>

        <section id="hiring-process" class="nw-container nw-how-process" aria-labelledby="how-process-title">
            <header class="nw-how-process__heading">
                <p class="nw-eyebrow">{{ __('The hiring journey') }}</p>
                <h2 id="how-process-title" class="nw-heading">{{ __('One clear process,') }}<br><em>{{ __('from application to decision.') }}</em></h2>
                <p class="nw-copy">{{ __('Four connected stages help your team work consistently and give every application a clear place in the process.') }}</p>
            </header>
            <ol class="nw-how-steps">
                @foreach ($steps as $step)
                    <li id="{{ $step['id'] }}" class="nw-how-step{{ $loop->even ? ' nw-how-step--reverse' : '' }}">
                        <span class="nw-how-step__number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="nw-how-step__copy">
                            <p class="nw-eyebrow">{{ __('Step :number', ['number' => $loop->iteration]) }}</p>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['description'] }}</p>
                        </div>
                        <figure class="nw-how-step__media{{ isset($step['inset']) ? ' nw-how-step__media--paired' : '' }}">
                            <div class="nw-how-step__frames">
                                <x-app-screenshot :name="$step['shot']" :label="$step['label']" :alt="$step['alt']"
                                    sizes="(max-width: 767px) calc(100vw - 120px), 424px" />
                                @isset($step['inset'])
                                    <x-app-screenshot class="nw-how-step__inset" device="phone" :name="$step['inset']['shot']" :alt="$step['inset']['alt']"
                                        sizes="(max-width: 767px) 96px, 128px" />
                                @endisset
                            </div>
                            <figcaption>{{ $step['caption'] }} <span>{{ __('Shown with sample data.') }}</span></figcaption>
                        </figure>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="nw-container nw-how-contact" aria-labelledby="how-contact-title">
            <div class="nw-how-contact__card">
                <p class="nw-eyebrow">{{ __('Bring your hiring together') }}</p>
                <h2 id="how-contact-title" class="nw-heading">{{ __('Ready for a more') }}<br><em>{{ __('connected recruitment process?') }}</em></h2>
                <p class="nw-copy">{{ __('Talk to us about bringing vacancies, applicant records and candidate progression into one organized workspace for your team.') }}</p>
                <div class="nw-how-contact__actions">
                    <a class="nw-button nw-button--primary" href="{{ route('contact') }}">{{ __('Contact us') }} <x-icon name="arrow-up-right" /></a>
                    <a class="nw-link" href="{{ route('workable-jobs.index') }}">{{ __('Looking for your next role?') }} <x-icon name="arrow-right" /></a>
                </div>
            </div>
        </section>
    </div>
</x-layout>
