<?php

$senderName = env('MAIL_FROM_NAME', env('APP_NAME', 'Marthire'));

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => in_array(strtolower(trim($senderName)), ['laravel', 'nearbyworks', 'marthire'], true) ? 'Marthire' : $senderName,
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Branding
    |--------------------------------------------------------------------------
    |
    | Assets and footer links used by the custom mail templates under
    | resources/views/vendor/mail. URLs are forced to HTTPS at render time,
    | so set APP_URL to your production HTTPS origin. Leave the footer link
    | URLs empty to omit them (avoids pointing users to non-existent pages).
    |
    */

    'logo' => env('MAIL_LOGO_URL', null),

    'footer' => [
        'support_url' => env('MAIL_FOOTER_SUPPORT_URL', '/contact'),
        'privacy_url' => env('MAIL_FOOTER_PRIVACY_URL'),
        'terms_url' => env('MAIL_FOOTER_TERMS_URL'),
        'unsubscribe_url' => env('MAIL_FOOTER_UNSUBSCRIBE_URL'),
        'linkedin_url' => env('MAIL_FOOTER_LINKEDIN_URL', 'https://linkedin.com/company/marthire'),
        'twitter_url' => env('MAIL_FOOTER_TWITTER_URL', 'https://twitter.com/marthirerecruit'),
        'github_url' => env('MAIL_FOOTER_GITHUB_URL'),
        'instagram_url' => env('MAIL_FOOTER_INSTAGRAM_URL', 'https://www.instagram.com/marthirerecruit/'),
        'facebook_url' => env('MAIL_FOOTER_FACEBOOK_URL', 'https://www.facebook.com/Marthirerecruit/'),
    ],

    'markdown' => [
        'theme' => 'marthire-theme',
        'paths' => [resource_path('views/vendor/mail')],
    ],

];
