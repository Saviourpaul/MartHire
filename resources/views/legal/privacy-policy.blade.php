@php
    $sections = [
        ['id' => 'who-we-are', 'title' => __('Who we are')],
        ['id' => 'information-we-handle', 'title' => __('Information we handle')],
        ['id' => 'how-we-use-information', 'title' => __('How and why we use it')],
        ['id' => 'video-interviews', 'title' => __('Video interviews')],
        ['id' => 'sharing', 'title' => __('Who receives information')],
        ['id' => 'retention', 'title' => __('Storage and retention')],
        ['id' => 'security', 'title' => __('Security')],
        ['id' => 'your-rights', 'title' => __('Your privacy rights')],
        ['id' => 'cookies-and-technology', 'title' => __('Cookies and similar technology')],
        ['id' => 'transfers', 'title' => __('Transfers and external services')],
        ['id' => 'breaches-and-complaints', 'title' => __('Breaches and complaints')],
        ['id' => 'children-and-changes', 'title' => __('Children and policy changes')],
        ['id' => 'contact', 'title' => __('Contact us')],
    ];
    $privacyContactUrl = $platformBrand['support_url'] ?? route('contact');
    $privacyContactEmail = $platformBrand['support_email'] ?? null;
    $privacyContactPhone = $platformBrand['support_phone'] ?? null;
    $privacyContactAddress = $platformBrand['support_address'] ?? null;
    $privacyContactUrlIsConfigured = filled($privacyContactUrl) && $privacyContactUrl !== route('contact');
    $chatRetentionDays = (int) config('interviews.room.chat_retention_days', 90);
    $privacyHasConfiguredContact = filled($privacyContactEmail)
        || filled($privacyContactPhone)
        || filled($privacyContactAddress)
        || $privacyContactUrlIsConfigured;
@endphp

<x-layout
    title="Privacy Policy"
    description="How Marthire handles account, profile, job application, video interview, organization, and security information."
>
    <x-legal-page
        title="{{ __('Privacy Policy') }}"
        intro="{{ __('This policy explains the personal information handled by Marthire when people look for jobs, apply, manage hiring, or contact us. It describes the current product behavior and the limits of our published retention and contact controls.') }}"
        :sections="$sections"
        updated="2026-12-18"
    >
        <section id="who-we-are" aria-labelledby="who-we-are-heading">
            <h2 id="who-we-are-heading">{{ __('Who we are') }}</h2>
            <p>
                {{ __('Marthire is a recruitment platform for job seekers and organizations. The legal name, registered address, and jurisdiction of the entity operating the Marthire service are not currently identified in the application settings. That information needs to be supplied by the operator.') }}
            </p>
            <p>
                {{ __('Marthire handles information for its own account, security, and platform operations. An organization that publishes a job decides whom to assess and may act as a separate controller for recruitment information it receives. Depending on the organization’s use and its agreement with Marthire, Marthire may process that information for the organization. Ask the hiring organization about its own applicant notice and decisions.') }}
            </p>
            
        </section>

        <section id="information-we-handle" aria-labelledby="information-we-handle-heading">
            <h2 id="information-we-handle-heading">{{ __('Information we handle') }}</h2>
            <p>{{ __('The information depends on which Marthire features you use and what you choose or are asked to provide.') }}</p>
            <ul>
                <li><strong>{{ __('Account and sign-in details.') }}</strong> {{ __('Name, email address, password hash, phone details, account role and status, email verification, and—if you choose Google sign-in—Google account identifier and basic profile details returned for sign-in.') }}</li>
                <li><strong>{{ __('Candidate profile and preferences.') }}</strong> {{ __('Professional headline and summary, résumé, work and education history, skills, profile links, job preferences, job-alert settings, location, and profile image.') }}</li>
                <li><strong>{{ __('Application details.') }}</strong> {{ __('Contact and location details, date of birth, nationality, gender and marital-status fields where requested, résumé and profile image, government identity-document type and upload where a job requires it, screening answers, and other files or details entered in an application. Profile forms may also collect self-identification details about gender or disability.') }}</li>
                <li><strong>{{ __('Hiring and organization records.') }}</strong> {{ __('Organization and job details, team member names, email addresses, roles and invitations; application stages, reviewer remarks, interview schedules and joining details; and messages or email delivery records relating to recruitment.') }}</li>
                <li><strong>{{ __('Requests and communications.') }}</strong> {{ __('Information supplied in an organization demo request, support enquiry, or email, including business contact details and the message itself.') }}</li>
                <li><strong>{{ __('Security and usage information.') }}</strong> {{ __('Session identifiers, IP address and browser user-agent stored with sessions, timestamps, authentication and security events, and the technical information needed to operate and protect the service.') }}</li>
                <li><strong>{{ __('Video interview information.') }}</strong> {{ __('When an interview takes place in the Marthire Interview Room: who joined and when, the room chat, private notes written by the interview panel, and records of moderation actions. See Video interviews below.') }}</li>
                <li><strong>{{ __('Information from connected services.') }}</strong> {{ __('Workable job postings and application responses when an organization connects Workable, and account details returned by Google when you choose Google sign-in.') }}</li>
            </ul>
            <p>{{ __('Do not upload information about another person unless you have authority to provide it for the application or hiring purpose.') }}</p>
            <p><strong>{{ __('Profile visibility setting.') }}</strong> {{ __('Candidate settings include a “visible to employers” preference, but the current application does not use that preference to control employer access. Do not rely on it as a privacy restriction; details submitted in an application are available to the organization reviewing that role.') }}</p>
        </section>

        <section id="how-we-use-information" aria-labelledby="how-we-use-information-heading">
            <h2 id="how-we-use-information-heading">{{ __('How and why we use it') }}</h2>
            <p>{{ __('Marthire uses information to create and secure accounts; show profiles and job listings; receive and route applications to the organization responsible for a role; support hiring teams with applicant review, stages, interviews and communications; respond to demo and support requests; maintain the Workable connection when enabled; prevent abuse; and operate, troubleshoot, and improve the platform.') }}</p>
            <p>{{ __('Depending on the context and applicable law, processing may be necessary to provide a service you requested or take steps before a contract, to meet a legal obligation, to protect important interests, or for a legitimate interest such as platform security and reliable recruitment operations. Where consent is the basis, it should be requested separately and may be withdrawn for future processing. An employer may determine its own lawful basis for its hiring decisions.') }}</p>
            <p>{{ __('The application code reviewed does not make automated hiring or candidate-selection decisions. Organizations make hiring decisions through their recruitment processes. Connected services may apply their own tools or decision processes.') }}</p>
        </section>

        <section id="video-interviews" aria-labelledby="video-interviews-heading">
            <h2 id="video-interviews-heading">{{ __('Video interviews') }}</h2>
            <p>{{ __('Organizations can hold interviews in the Marthire Interview Room, a private video room that opens in the browser. Only the candidate, the people the organization names on the interview panel, and the organization’s Owners or HR Managers can join. When an Owner or HR Manager joins as a moderator, that is recorded in the organization’s activity log.') }}</p>
            <ul>
                <li><strong>{{ __('Interviews are not recorded.') }}</strong> {{ __('Marthire does not record or store the audio, video, or screen sharing of an interview. Transcription and AI features are not used in the Interview Room. If they are added, they will be off by default, explained before use, and used only with consent.') }}</li>
                <li><strong>{{ __('Camera and microphone.') }}</strong> {{ __('Your browser asks for permission only when you choose to check your devices or join, and only on the interview room page. You can join with audio only, turn your camera or microphone off at any time, and leave whenever you want.') }}</li>
                <li><strong>{{ __('How the call is carried.') }}</strong> {{ __('Live audio, video, and screen sharing travel through LiveKit Cloud, our video provider, using encrypted connections. LiveKit connects each call through its servers nearest to the people in it. LiveKit receives the name shown to others in the room and the technical connection details it needs to run the call, such as IP address and connection quality. The room identity Marthire gives LiveKit is a random code; it does not contain your email address or account number.') }}</li>
                <li><strong>{{ __('Where LiveKit keeps data.') }}</strong> {{ __('Marthire’s LiveKit project stores its session analytics in the European Union (Frankfurt) data region. We do not use LiveKit’s agent recording or observability features for interviews.') }}</li>
                <li><strong>{{ __('Room chat.') }}</strong> {{ __('Everyone in the room, including the candidate, can see the chat. Marthire stores chat messages encrypted and deletes them automatically :days days after they were sent.', ['days' => $chatRetentionDays]) }}</li>
                <li><strong>{{ __('Private panel notes.') }}</strong> {{ __('Panel members can write notes during the interview. Each note is visible only to the person who wrote it; the candidate never sees it. Notes are stored encrypted and kept with the application record. They are deleted when the candidate’s personal data is permanently deleted.') }}</li>
                <li><strong>{{ __('Attendance and moderation.') }}</strong> {{ __('Marthire records who joined the room and when. If the host or a moderator removes someone or ends the interview, that action is recorded in the organization’s activity log. Access to the room uses short-lived passes that expire within ten minutes and are never stored.') }}</li>
            </ul>
        </section>

        <section id="sharing" aria-labelledby="sharing-heading">
            <h2 id="sharing-heading">{{ __('Who receives information') }}</h2>
            <ul>
                <li>{{ __('The organization named on a job application and its authorized hiring team receive the application details and documents submitted for that role.') }}</li>
                <li>{{ __('If a Workable-connected application is submitted, Marthire forwards the answers and files to that employer’s Workable account. Workable then handles the data under its own service terms and the employer’s configuration.') }}</li>
                <li>{{ __('Other organization members receive information according to their workspace and job permissions. The organization controls the membership and role assignments in its workspace.') }}</li>
                <li>{{ __('Configured hosting, storage, email-delivery, and security providers may process information to run the service. The selected provider depends on the production deployment and configuration.') }}</li>
                <li>{{ __('LiveKit Cloud carries the audio, video, and screen sharing of interviews held in the Marthire Interview Room, as described in Video interviews above.') }}</li>
                <li>{{ __('Google receives information when you use Google sign-in. The browser also requests Google Fonts on pages that load those fonts, and the v2 onboarding experience loads some images from Unsplash. Those providers may receive ordinary request metadata such as your IP address and browser information.') }}</li>
                <li>{{ __('When you set a password, the application checks it against known compromised passwords using the Pwned Passwords range service. The verifier sends only the first five characters of a SHA-1 password hash to that service; it does not send the full password or full hash.') }}</li>
                <li>{{ __('Information may also be disclosed where required by law or to protect the service, users, or another person.') }}</li>
            </ul>
            <p>{{ __('The application code reviewed contains no advertising pixel or website-analytics integration. We do not describe an external analytics or advertising recipient because none was found in the reviewed application code.') }}</p>
        </section>

        <section id="retention" aria-labelledby="retention-heading">
            <h2 id="retention-heading">{{ __('Storage and retention') }}</h2>
            <p>{{ __('Account and profile information is kept while the account is in use, subject to the account lifecycle and recruitment records described below. Application records may remain available to the hiring organization after an account is closed so it can keep recruitment history. Marthire does not currently publish one fixed retention period for every application, message, audit record, or organization record.') }}</p>
            <p>{{ __('Closing an account from profile settings revokes access and closes the account, but it does not itself run the permanent data-purge process. Recruitment records and uploaded documents may therefore remain after self-service closure. Permanent administrative or inactivity deletion anonymizes or redacts recruitment records and queues associated personal files for deletion.') }}</p>
            <p>{{ __('By default, an applicant account with no successful sign-in for 30 days may enter a scheduled deletion process with a 7-day warning period. Signing in cancels the pending inactivity deletion. These periods can be changed by service configuration.') }}</p>
            <p>{{ __('For a Workable application, Marthire removes the stored answers and uploaded files after successful forwarding or when the connected job is no longer found. When delivery fails or has an ambiguous result, the application and files can remain available for operational retry. Although a 30-day retention setting exists, the current code does not enforce it with an automatic purge. We cannot promise a maximum retention period for those failed or ambiguous submissions until this control is completed.') }}</p>
            <p>{{ __('Interview room chat is deleted automatically :days days after it was sent. Private panel notes are kept with the application record. Marthire does not record interview audio or video.', ['days' => $chatRetentionDays]) }}</p>
            <p>{{ __('Personal files are stored on a configured private storage disk for applications and identity documents; profile images and organization branding use public-media storage. The actual storage provider and region depend on deployment configuration.') }}</p>
        </section>

        <section id="security" aria-labelledby="security-heading">
            <h2 id="security-heading">{{ __('Security') }}</h2>
            <p>{{ __('The application hashes passwords, verifies email addresses, limits certain sensitive actions, scopes organization records, checks permissions for private document access, and stores application uploads on a private disk by default. Selected fields—including candidate self-identification values, Workable application payloads, and interview room chat and private notes—are encrypted by the application.') }}</p>
            <p>{{ __('These controls do not mean that every database field or stored file is encrypted at rest. Security also depends on production configuration, provider controls, access management, backups, and operational practices. No system can be guaranteed completely secure.') }}</p>
        </section>

        <section id="your-rights" aria-labelledby="your-rights-heading">
            <h2 id="your-rights-heading">{{ __('Your privacy rights') }}</h2>
            <p>{{ __('Subject to applicable law and any lawful limits, you may request access to your personal data, correction, erasure, restriction of processing, objection, portability, or withdrawal of consent where processing relies on consent. You may also complain to the relevant data-protection authority, including the Nigeria Data Protection Commission where applicable.') }}</p>
            <p>{{ __('You can update some account and profile information in your settings. Marthire does not currently provide a self-service data-export or privacy-rights request workflow.') }}
                @if ($privacyHasConfiguredContact)
                    {{ __('To make another request, use the support contact in the Contact section below and describe the right you want to exercise. We may ask for information needed to verify your identity.') }}
                @else
                    {{ __('This deployment has no configured privacy email or request URL, so the current site does not provide a direct channel for these requests. The operator must publish one. If your request concerns a job application, contact the hiring organization as well.') }}
                @endif
            </p>
        </section>

        <section id="cookies-and-technology" aria-labelledby="cookies-and-technology-heading">
            <h2 id="cookies-and-technology-heading">{{ __('Cookies and similar technology') }}</h2>
            <p>{{ __('Marthire uses session and security cookies needed for sign-in, request protection, and account preferences. A remember-me cookie may be set if you select that option. The site also stores your light, dark, or system appearance preference in your browser’s local storage. These are not used by the application as advertising or analytics trackers.') }}</p>
            <p>{{ __('No optional analytics or advertising cookies were found in the reviewed code. The site does not currently show a cookie-preference banner or provide a separate cookie-settings control. If non-essential cookies or similar tracking are introduced, the operator must add the appropriate notice and consent controls before using them.') }}</p>
        </section>

        <section id="transfers" aria-labelledby="transfers-heading">
            <h2 id="transfers-heading">{{ __('Transfers and external services') }}</h2>
            <p>{{ __('Marthire may process information in countries where the configured hosting, storage, email, authentication, or recruitment providers operate. The application repository does not identify the production regions or document the transfer safeguards selected for each provider. Those details must be confirmed by the operator for the live deployment. External job links and meeting links are governed by the destination provider’s terms and privacy notice. For the Marthire Interview Room, LiveKit stores its session analytics in the European Union (Frankfurt); the call itself is routed through the LiveKit servers nearest to the people in it, which may be in other countries.') }}</p>
        </section>

        <section id="breaches-and-complaints" aria-labelledby="breaches-and-complaints-heading">
            <h2 id="breaches-and-complaints-heading">{{ __('Breaches and complaints') }}</h2>
            <p>{{ __('If a personal-data breach occurs, Marthire will investigate and take steps to contain and assess it. Where the NDPA applies, the controller must notify the Commission within 72 hours after becoming aware of a breach that is likely to create a risk to people’s rights and freedoms, and notify affected people without delay where the breach is likely to create a high risk.') }}</p>
            <p>{{ __('You may lodge a complaint with the') }} <a href="https://ndpc.gov.ng/" target="_blank" rel="noopener noreferrer">{{ __('Nigeria Data Protection Commission') }}</a> {{ __('where it has jurisdiction.') }}</p>
        </section>

        <section id="children-and-changes" aria-labelledby="children-and-changes-heading">
            <h2 id="children-and-changes-heading">{{ __('Children and policy changes') }}</h2>
            <p>{{ __('Marthire is a recruitment service. The current registration flow does not verify a user’s age. Use the service only if you have legal capacity under the law that applies to you, and do not provide a child’s information unless you have authority and a lawful reason to do so.') }}</p>
            <p>{{ __('We may update this policy as the service or applicable law changes. The effective date above identifies the current published version. Where the law requires notice or renewed consent, we will provide it before relying on the change.') }}</p>
        </section>

        <section id="contact" aria-labelledby="contact-heading">
            <h2 id="contact-heading">{{ __('Contact us') }}</h2>
            @if ($privacyHasConfiguredContact)
                <p>{{ __('For privacy requests and questions, use the configured Marthire contact details:') }}</p>
                <ul>
                    @if (filled($privacyContactEmail))
                        <li>{{ __('Email:') }} <a href="mailto:{{ $privacyContactEmail }}">{{ $privacyContactEmail }}</a></li>
                    @endif
                    @if (filled($privacyContactPhone))
                        <li>{{ __('Phone:') }} <a href="tel:{{ preg_replace('/[^0-9+]/', '', $privacyContactPhone) }}">{{ $privacyContactPhone }}</a></li>
                    @endif
                    @if (filled($privacyContactAddress))
                        <li>{{ __('Mailing address:') }} {{ $privacyContactAddress }}</li>
                    @endif
                    @if ($privacyContactUrlIsConfigured)
                        <li>{{ __('Support:') }} <a href="{{ $privacyContactUrl }}">{{ __('contact Marthire') }}</a></li>
                    @endif
                </ul>
            @else
                <p>{{ __('A privacy email or request URL is not configured, and the public Contact page does not provide a privacy-request form. The operator must publish a working contact channel before users can submit privacy requests through this site.') }}</p>
            @endif
            <p>{{ __('The legal operating entity, registered address, and a named data-protection contact have not been provided in the application settings and should be published by the operator.') }}</p>
            <p>{{ __('See also our') }} <a href="{{ route('terms-of-service') }}">{{ __('Terms of Service') }}</a>.</p>
        </section>
    </x-legal-page>
</x-layout>
