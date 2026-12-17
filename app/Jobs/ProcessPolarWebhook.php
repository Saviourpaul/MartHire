<?php

namespace App\Jobs;

use App\Services\Billing\PolarSubscriptionSync;
use Illuminate\Support\Facades\Log;
use Spatie\WebhookClient\Jobs\ProcessWebhookJob;

/**
 * Handles a verified, stored Polar webhook. Every subscription.* event carries
 * the whole subscription, so all of them go through the same sync; replays and
 * duplicates are harmless because the sync sets state rather than adding to it.
 */
class ProcessPolarWebhook extends ProcessWebhookJob
{
    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    private const SUBSCRIPTION_EVENTS = [
        'subscription.created',
        'subscription.active',
        'subscription.updated',
        'subscription.canceled',
        'subscription.uncanceled',
        'subscription.past_due',
        'subscription.revoked',
    ];

    public function handle(PolarSubscriptionSync $sync): void
    {
        $payload = (array) $this->webhookCall->payload;
        $type = (string) ($payload['type'] ?? '');
        $data = $payload['data'] ?? null;

        if (! in_array($type, self::SUBSCRIPTION_EVENTS, true)) {
            return; // orders, checkouts, customers, benefits: nothing in Marthire depends on them
        }

        if (! is_array($data)) {
            Log::warning('Polar webhook without subscription data.', ['type' => $type, 'webhook_call_id' => $this->webhookCall->getKey()]);

            return;
        }

        $sync->apply($data);
    }
}
