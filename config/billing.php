<?php

/*
|--------------------------------------------------------------------------
| Organization plans
|--------------------------------------------------------------------------
| Organizations pay; job seekers never do. Every approved organization starts
| on Free and upgrades from Billing. Prices live in Polar; Marthire only maps
| Polar product IDs to a plan and enforces that plan's limits.
|
| A null limit means unlimited. Limits apply to new actions only: existing
| members, jobs and applications stay accessible after a downgrade.
*/

return [

    'default_plan' => 'free',

    'plans' => [
        'free' => [
            'name' => 'Free',
            'limits' => [
                'members' => 1,                  // owner only
                'open_jobs' => 2,
                'applicants_per_job_month' => 25,
            ],
            'features' => [
                'interview_room' => false,
            ],
            'products' => [],
        ],
        'starter' => [
            'name' => 'Starter',
            'limits' => [
                'members' => 3,
                'open_jobs' => 5,
                'applicants_per_job_month' => 250,
            ],
            // The built-in interview room is on Starter and Pro (decided 17 Dec 2026).
            'features' => [
                'interview_room' => true,
            ],
            // Used only for the estimate shown before a plan change; Polar's price is what is charged.
            'prices' => [
                'monthly' => (int) env('BILLING_PRICE_STARTER_MONTHLY', 1900),
                'yearly' => (int) env('BILLING_PRICE_STARTER_YEARLY', 18000),
            ],
            'products' => [
                'monthly' => env('POLAR_PRODUCT_STARTER_MONTHLY'),
                'yearly' => env('POLAR_PRODUCT_STARTER_YEARLY'),
            ],
        ],
        'pro' => [
            'name' => 'Pro',
            'limits' => [
                'members' => null,
                'open_jobs' => null,
                'applicants_per_job_month' => null,
            ],
            'features' => [
                'interview_room' => true,
            ],
            'prices' => [
                'monthly' => (int) env('BILLING_PRICE_PRO_MONTHLY', 12900),
                'yearly' => (int) env('BILLING_PRICE_PRO_YEARLY', 123600),
            ],
            'products' => [
                'monthly' => env('POLAR_PRODUCT_PRO_MONTHLY'),
                'yearly' => env('POLAR_PRODUCT_PRO_YEARLY'),
            ],
        ],
    ],

    'polar' => [
        'access_token' => env('POLAR_ACCESS_TOKEN'),
        'webhook_secret' => env('POLAR_WEBHOOK_SECRET'),
        // sandbox | production
        'server' => env('POLAR_SERVER', 'sandbox'),
        'base_urls' => [
            'sandbox' => 'https://sandbox-api.polar.sh',
            'production' => 'https://api.polar.sh',
        ],
        // Sent as the Polar-Version header so Polar's next default version cannot change
        // payloads under us. Set the webhook endpoint to the same version in Polar.
        'api_version' => env('POLAR_API_VERSION', '2026-10'),
        // Discounts that must not follow a customer to another plan (e.g. Starter-only promos).
        // Comma-separated Polar discount IDs; they are removed when the plan changes.
        'non_carryover_discounts' => array_values(array_filter(array_map('trim', explode(',', (string) env('POLAR_NON_CARRYOVER_DISCOUNTS', ''))))),
        // Pause before retrying once when Polar reports the subscription is locked (409).
        'locked_retry_ms' => 1000,
    ],

];
