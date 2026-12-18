<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Marthire Interview Room
    |--------------------------------------------------------------------------
    |
    | Nobody gets into the room outside the join window: from join_early_minutes
    | before the start to join_late_minutes after the end. The candidate's
    | signed link expires when the window closes.
    |
    */

    'room' => [
        'join_early_minutes' => (int) env('INTERVIEW_ROOM_JOIN_EARLY_MINUTES', 15),
        'join_late_minutes' => (int) env('INTERVIEW_ROOM_JOIN_LATE_MINUTES', 30),
        // Seconds an empty room stays open before the video service closes it.
        'empty_timeout' => (int) env('INTERVIEW_ROOM_EMPTY_TIMEOUT', 600),
        // livekit, or fake for tests and local work without LiveKit keys.
        'driver' => env('INTERVIEW_ROOM_DRIVER', 'livekit'),
        // Room chat is deleted this many days after it was sent (the privacy
        // policy shows this value). Private panel notes follow the application.
        'chat_retention_days' => max(1, (int) env('INTERVIEW_ROOM_CHAT_RETENTION_DAYS', 90)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default system interview email templates
    |--------------------------------------------------------------------------
    |
    | Seeded (as organization_id = null, is_system = true) by the
    | install_system_interview_email_templates migration, and used as the
    | fallback by EmailTemplateService::resolve() whenever an organization
    | hasn't configured its own override for a given interview email type.
    | Keys must match App\Enums\InterviewTemplateType values. Bodies may use
    | the placeholders listed in InterviewTemplateRenderer::PLACEHOLDERS.
    |
    */

    'defaults' => [
        'interview_online' => [
            'name' => 'Online interview invitation',
            'subject' => 'Interview invitation: {{ job_title }} at {{ organization_name }}',
            'body' => "Hi {{ candidate_name }},\n\nThank you for applying for {{ job_title }} at {{ organization_name }}. We'd like to invite you to an online interview on {{ interview_date }} at {{ interview_time }} ({{ timezone }}).\n\nJoin here: {{ meeting_link }}\n\nIf you have any questions, please contact {{ contact_name }} at {{ contact_phone }}.\n\n{{ instructions }}\n\nWe look forward to speaking with you.",
        ],
        'interview_onsite' => [
            'name' => 'Onsite interview invitation',
            'subject' => 'Interview invitation: {{ job_title }} at {{ organization_name }}',
            'body' => "Hi {{ candidate_name }},\n\nThank you for applying for {{ job_title }} at {{ organization_name }}. We'd like to invite you to an onsite interview on {{ interview_date }} at {{ interview_time }} ({{ timezone }}).\n\nLocation: {{ venue_name }}, {{ address }}\n\nIf you have any questions, please contact {{ contact_name }} at {{ contact_phone }}.\n\n{{ instructions }}\n\nWe look forward to meeting you.",
        ],
        'interview_reschedule' => [
            'name' => 'Interview rescheduled',
            'subject' => 'Your interview for {{ job_title }} has been rescheduled',
            'body' => "Hi {{ candidate_name }},\n\nYour interview for {{ job_title }} at {{ organization_name }} has been rescheduled to {{ interview_date }} at {{ interview_time }} ({{ timezone }}).\n\nIf you have any questions, please contact {{ contact_name }} at {{ contact_phone }}.\n\n{{ instructions }}",
        ],
        'interview_cancel' => [
            'name' => 'Interview cancelled',
            'subject' => 'Your interview for {{ job_title }} has been cancelled',
            'body' => "Hi {{ candidate_name }},\n\nYour interview for {{ job_title }} at {{ organization_name }} scheduled for {{ interview_date }} at {{ interview_time }} ({{ timezone }}) has been cancelled.\n\nIf you have any questions, please contact {{ contact_name }} at {{ contact_phone }}.",
        ],
    ],

    'subject_max_length' => 255,
    'body_max_length' => 20000,

];
