@php
    $sections = [
        ['id' => 'agreement', 'title' => __('Agreement and eligibility')],
        ['id' => 'accounts', 'title' => __('Accounts and security')],
        ['id' => 'job-seekers', 'title' => __('Job-seeker responsibilities')],
        ['id' => 'organizations', 'title' => __('Organization responsibilities')],
        ['id' => 'jobs-and-use', 'title' => __('Jobs and acceptable use')],
        ['id' => 'applications', 'title' => __('Applications and recruitment records')],
        ['id' => 'teams', 'title' => __('Organizations and team access')],
        ['id' => 'integrations', 'title' => __('Integrations and communications')],
        ['id' => 'fees', 'title' => __('Fees and billing')],
        ['id' => 'content-and-ip', 'title' => __('Content and intellectual property')],
        ['id' => 'availability-and-liability', 'title' => __('Availability and liability')],
        ['id' => 'suspension-and-termination', 'title' => __('Suspension and termination')],
        ['id' => 'law-and-changes', 'title' => __('Disputes, governing law, and changes')],
        ['id' => 'contact', 'title' => __('Contact us')],
    ];
    $termsContactUrl = $platformBrand['support_url'] ?? route('contact');
    $termsContactEmail = $platformBrand['support_email'] ?? null;
    $termsContactPhone = $platformBrand['support_phone'] ?? null;
    $termsContactAddress = $platformBrand['support_address'] ?? null;
    $termsContactUrlIsConfigured = filled($termsContactUrl) && $termsContactUrl !== route('contact');
    $termsHasConfiguredContact = filled($termsContactEmail)
        || filled($termsContactPhone)
        || filled($termsContactAddress)
        || $termsContactUrlIsConfigured;
@endphp

<x-layout
    title="Terms of Service"
    description="Terms for using Marthire job discovery, applications, and organization hiring tools."
>
    <x-legal-page
        title="{{ __('Terms of Service') }}"
        intro="{{ __('These terms cover access to Marthire’s job discovery, application, and hiring tools. Read them together with the Privacy Policy, which explains how personal information is handled.') }}"
        :sections="$sections"
    >
        <section id="agreement" aria-labelledby="agreement-heading">
            <h2 id="agreement-heading">{{ __('Agreement and eligibility') }}</h2>
            <p>{{ __('By creating an account or using Marthire, you agree to these Terms of Service and our') }} <a href="{{ route('privacy-policy') }}">{{ __('Privacy Policy') }}</a>. {{ __('If you use Marthire for an organization, you confirm that you are authorized to accept these terms for it. You must have legal capacity to enter into an agreement under the law that applies to you.') }}</p>
            <p>{{ __('The service helps job seekers find opportunities and helps organizations manage recruitment. Marthire is not the employer for jobs listed by organizations and does not promise that a role will remain available or result in an interview, offer, or hire.') }}</p>
        </section>

        <section id="accounts" aria-labelledby="accounts-heading">
            <h2 id="accounts-heading">{{ __('Accounts and security') }}</h2>
            <p>{{ __('Provide accurate account information, keep it up to date, protect your sign-in credentials, and promptly tell us if you suspect unauthorized access. Do not share an account between people. You are responsible for activity carried out through your account, subject to applicable law.') }}</p>
            <p>{{ __('Marthire may require email verification and may restrict accounts that are suspended, unverified, inactive, or presenting a security risk. Account settings let you update some personal details and close your account. Account closure is not immediate permanent erasure; see the Privacy Policy for the current account and recruitment-record handling.') }}</p>
        </section>

        <section id="job-seekers" aria-labelledby="job-seekers-heading">
            <h2 id="job-seekers-heading">{{ __('Job-seeker responsibilities') }}</h2>
            <p>{{ __('Keep your profile, résumé, applications, and supporting documents truthful, relevant, and lawfully supplied. You are responsible for information you submit and for having permission to share any document or personal information belonging to someone else.') }}</p>
            <p>{{ __('Use application details only for the role and hiring organization you selected. Do not submit false identities, forged documents, malicious files, or material that violates another person’s rights.') }}</p>
        </section>

        <section id="organizations" aria-labelledby="organizations-heading">
            <h2 id="organizations-heading">{{ __('Organization responsibilities') }}</h2>
            <p>{{ __('Organizations are responsible for their job descriptions, hiring criteria, candidate communications, and employment decisions. Keep job information accurate and lawful; use applicant data only for legitimate recruitment and related administration; restrict access to people who need it; and comply with applicable employment, anti-discrimination, privacy, and recordkeeping laws.') }}</p>
            <p>{{ __('Organizations must have an appropriate legal basis and provide any notices required for candidate data they control. They must not use Marthire to discriminate unlawfully, mislead applicants, collect irrelevant sensitive information, or contact candidates for unrelated purposes.') }}</p>
        </section>

        <section id="jobs-and-use" aria-labelledby="jobs-and-use-heading">
            <h2 id="jobs-and-use-heading">{{ __('Jobs and acceptable use') }}</h2>
            <p>{{ __('Do not use Marthire to break the law, infringe rights, misrepresent a role or organization, distribute harmful code, scrape or disrupt the service, bypass access controls, or harass, threaten, or exploit another person. Do not post unlawful, deceptive, discriminatory, or fraudulent opportunities.') }}</p>
            <p>{{ __('We may review or remove content and restrict access where reasonably needed to protect users, comply with law, investigate abuse, or enforce these terms. A job may be imported from an employer’s Workable account; the employer remains responsible for that listing and its application process.') }}</p>
        </section>

        <section id="applications" aria-labelledby="applications-heading">
            <h2 id="applications-heading">{{ __('Applications and recruitment records') }}</h2>
            <p>{{ __('When you apply, the information and documents you submit are shared with the organization reviewing that role and its authorized hiring team. For some Workable-connected roles, Marthire forwards your application to the employer’s Workable account. You are responsible for checking the employer and role before sending an application.') }}</p>
            <p>{{ __('Hiring organizations decide how to evaluate candidates and how long to retain their recruitment records. Marthire provides tools to manage applications, communications, and interviews; it does not make the organization’s hiring decision. The Privacy Policy describes Marthire’s current retention and deletion behavior, including limits in the Workable retry process.') }}</p>
        </section>

        <section id="teams" aria-labelledby="teams-heading">
            <h2 id="teams-heading">{{ __('Organizations and team access') }}</h2>
            <p>{{ __('Organization owners and authorized members control invitations and assign workspace roles. They are responsible for inviting only authorized people, selecting suitable role permissions, promptly removing access that is no longer needed, and maintaining the confidentiality of candidate information available in the workspace.') }}</p>
            <p>{{ __('An invitation may be accepted only by the person it was sent to. Do not use another person’s invitation or access an organization’s workspace without authorization.') }}</p>
        </section>

        <section id="integrations" aria-labelledby="integrations-heading">
            <h2 id="integrations-heading">{{ __('Integrations and communications') }}</h2>
            <p>{{ __('Marthire supports Google sign-in and an optional Workable connection configured by an organization. Some emails are sent through the delivery provider selected for the service. The selected provider and its own terms govern its part of the service. Marthire stores interview links and details supplied by users but does not provide the linked meeting service.') }}</p>
            <p>{{ __('You authorize Marthire to send service, security, application, interview, and invitation messages needed for the features you use. Notification preferences may control some optional alerts; important account or security notices may still be sent.') }}</p>
        </section>

        <section id="fees" aria-labelledby="fees-heading">
            <h2 id="fees-heading">{{ __('Fees and billing') }}</h2>
            <p>{{ __('The reviewed application does not implement in-product subscriptions, checkout, or payment processing. These Terms do not promise that all services are free. If Marthire introduces a paid service or an organization has a separate commercial agreement, the applicable price and terms must be provided before that charge or service applies.') }}</p>
        </section>

        <section id="content-and-ip" aria-labelledby="content-and-ip-heading">
            <h2 id="content-and-ip-heading">{{ __('Content and intellectual property') }}</h2>
            <p>{{ __('You or your organization keep the rights you hold in information and materials you submit. You give Marthire permission to host, store, display, and transmit those materials only as needed to operate the features you use, deliver applications to the selected employer, and support the relevant recruitment workflow.') }}</p>
            <p>{{ __('Marthire and its licensors retain rights in the platform software, service design, and brand assets. You may not copy, modify, resell, or reverse engineer the service except where applicable law permits or we have given written permission.') }}</p>
        </section>

        <section id="availability-and-liability" aria-labelledby="availability-and-liability-heading">
            <h2 id="availability-and-liability-heading">{{ __('Availability and liability') }}</h2>
            <p>{{ __('Marthire may change, maintain, or discontinue features and cannot promise uninterrupted access or that third-party integrations will always work. Job listings, employer responses, and application outcomes can change and are not guaranteed by Marthire.') }}</p>
            <p>{{ __('To the extent permitted by applicable law, Marthire provides the service as available and excludes implied warranties that the law allows it to exclude. Marthire is not responsible for an employer’s job description, hiring decision, communications, or handling of applicant data, or for third-party services outside Marthire’s control.') }}</p>
            <p>{{ __('Nothing in these Terms excludes liability or a right that cannot lawfully be excluded or limited. The legal operator, governing jurisdiction, and any monetary liability cap have not been supplied or configured, so these Terms do not invent them.') }}</p>
        </section>

        <section id="suspension-and-termination" aria-labelledby="suspension-and-termination-heading">
            <h2 id="suspension-and-termination-heading">{{ __('Suspension and termination') }}</h2>
            <p>{{ __('You may stop using Marthire and close your account through account settings where that option is available. We may suspend or restrict access for a material breach, security risk, unlawful use, or where required by law. Where practical and lawful, we will provide a reason and an opportunity to address the issue.') }}</p>
            <p>{{ __('Closing or suspending an account does not automatically erase applications, hiring records, backups, or information an employer already received. Retention and deletion depend on the process described in the') }} <a href="{{ route('privacy-policy') }}">{{ __('Privacy Policy') }}</a> {{ __('and on applicable law.') }}</p>
        </section>

        <section id="law-and-changes" aria-labelledby="law-and-changes-heading">
            <h2 id="law-and-changes-heading">{{ __('Disputes, governing law, and changes') }}</h2>
            <p>{{ __('If a dispute arises, contact us first so we can try to resolve it informally. This does not prevent either party from using a legal remedy or complaint process available under applicable law. The operator has not supplied its legal domicile or selected a governing law and court, so these Terms do not state a contractual choice of law or exclusive forum. Mandatory consumer and data-protection rights remain unaffected.') }}</p>
            <p>{{ __('We may revise these Terms as the service changes. The updated date at the top identifies the current text. Where notice or renewed agreement is required by law, we will provide it before the change takes effect.') }}</p>
        </section>

        <section id="contact" aria-labelledby="contact-heading">
            <h2 id="contact-heading">{{ __('Contact us') }}</h2>
            @if ($termsHasConfiguredContact)
                <p>{{ __('For questions about these Terms, use the configured Marthire contact details:') }}</p>
                <ul>
                    @if (filled($termsContactEmail))
                        <li>{{ __('Email:') }} <a href="mailto:{{ $termsContactEmail }}">{{ $termsContactEmail }}</a></li>
                    @endif
                    @if (filled($termsContactPhone))
                        <li>{{ __('Phone:') }} <a href="tel:{{ preg_replace('/[^0-9+]/', '', $termsContactPhone) }}">{{ $termsContactPhone }}</a></li>
                    @endif
                    @if (filled($termsContactAddress))
                        <li>{{ __('Mailing address:') }} {{ $termsContactAddress }}</li>
                    @endif
                    @if ($termsContactUrlIsConfigured)
                        <li>{{ __('Support:') }} <a href="{{ $termsContactUrl }}">{{ __('contact Marthire') }}</a></li>
                    @endif
                </ul>
            @else
                <p>{{ __('A support email or request URL is not configured in the platform settings. The operator must publish a working contact channel for questions about these Terms.') }}</p>
            @endif
            <p>{{ __('See also our') }} <a href="{{ route('privacy-policy') }}">{{ __('Privacy Policy') }}</a>.</p>
        </section>
    </x-legal-page>
</x-layout>
