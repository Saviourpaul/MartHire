<?php

return [
    'configs' => [
        [
            'name' => 'polar',
            'signing_secret' => env('POLAR_WEBHOOK_SECRET'),
            // Polar uses Standard Webhooks headers; the validator reads all three.
            'signature_header_name' => 'webhook-signature',
            'signature_validator' => App\Services\Billing\PolarSignatureValidator::class,
            'webhook_profile' => Spatie\WebhookClient\WebhookProfile\ProcessEverythingWebhookProfile::class,
            'webhook_response' => Spatie\WebhookClient\WebhookResponse\DefaultRespondsTo::class,
            'webhook_model' => Spatie\WebhookClient\Models\WebhookCall::class,
            'store_headers' => ['webhook-id', 'webhook-timestamp'],
            'store_attachments' => false,
            'process_webhook_job' => App\Jobs\ProcessPolarWebhook::class,
        ],
    ],

    'delete_after_days' => 30,

    'add_unique_token_to_route_name' => false,
];
