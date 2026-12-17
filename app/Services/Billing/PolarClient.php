<?php

namespace App\Services\Billing;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The Polar API calls Marthire makes; the resulting plan state also arrives by webhook. */
class PolarClient
{
    /** Starts a hosted checkout for one product; returns the Polar URL to send the buyer to. */
    public function checkoutUrl(Organization $organization, User $buyer, string $productId, string $successUrl, string $returnUrl): string
    {
        $response = $this->request()->post('/v1/checkouts/', [
            'products' => [$productId],
            // The organization is the customer: one Polar customer per organization.
            'external_customer_id' => (string) $organization->id,
            'customer_email' => $buyer->email,
            'customer_name' => $organization->name,
            'is_business_customer' => true,
            'metadata' => ['organization_id' => $organization->id, 'started_by' => $buyer->id],
            'success_url' => $successUrl,
            'return_url' => $returnUrl,
        ]);

        $url = $response->json('url');
        if ($response->failed() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new PolarRequestFailed('Polar did not return a checkout URL (HTTP '.$response->status().').', $response->status());
        }

        return $url;
    }

    /** A short-lived link to Polar's customer portal, where invoices, cards and cancellation live. */
    public function customerPortalUrl(Organization $organization, string $returnUrl): string
    {
        $response = $this->request()->post('/v1/customer-sessions/', [
            'customer_id' => $organization->polar_customer_id,
            'return_url' => $returnUrl,
        ]);

        $url = $response->json('customer_portal_url');
        if ($response->failed() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new PolarRequestFailed('Polar did not return a customer portal URL (HTTP '.$response->status().').', $response->status());
        }

        return $url;
    }

    /**
     * Moves an existing subscription to another product (Polar's Update Subscription).
     * `invoice` changes now and charges the prorated difference; Polar applies it only if
     * that payment succeeds. `next_period` schedules the change for the next renewal.
     *
     * @return array<string, mixed> the updated subscription
     */
    public function changeSubscription(string $subscriptionId, string $productId, string $prorationBehavior, bool $clearDiscount = false): array
    {
        $payload = ['product_id' => $productId, 'proration_behavior' => $prorationBehavior];
        if ($clearDiscount) {
            $payload['discount_id'] = null;
        }

        return $this->updateSubscription($subscriptionId, $payload);
    }

    /**
     * Drops a change scheduled for the next renewal.
     *
     * @return array<string, mixed> the updated subscription
     */
    public function cancelScheduledChange(string $subscriptionId): array
    {
        return $this->updateSubscription($subscriptionId, ['pending_update' => null]);
    }

    public function isConfigured(): bool
    {
        return filled(config('billing.polar.access_token'));
    }

    /**
     * Never retried on an error response: a declined or interrupted charge must not be
     * attempted again automatically. A 409 (subscription locked by another update) is
     * retried once after a short pause.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function updateSubscription(string $subscriptionId, array $payload): array
    {
        $send = fn (): Response => $this->request(retry: false)->patch('/v1/subscriptions/'.rawurlencode($subscriptionId), $payload);

        $response = $send();
        if ($response->status() === 409) {
            usleep((int) config('billing.polar.locked_retry_ms', 1000) * 1000);
            $response = $send();
        }

        $subscription = $response->json();
        if ($response->failed() || ! is_array($subscription) || ! isset($subscription['id'])) {
            $detail = $response->json('detail');

            throw new PolarRequestFailed(
                'Polar did not update the subscription (HTTP '.$response->status().').',
                $response->status(),
                is_string($detail) ? $detail : null,
            );
        }

        return $subscription;
    }

    /**
     * Pinned to one Polar API version so a new default version cannot change payloads
     * under us. Only connection failures are retried, and only for calls that cannot charge.
     */
    private function request(bool $retry = true): PendingRequest
    {
        $server = config('billing.polar.server') === 'production' ? 'production' : 'sandbox';

        $request = Http::baseUrl((string) config("billing.polar.base_urls.{$server}"))
            ->withToken((string) config('billing.polar.access_token'))
            ->acceptJson()
            ->timeout(15);

        $version = config('billing.polar.api_version');
        if (filled($version)) {
            $request->withHeaders(['Polar-Version' => (string) $version]);
        }

        return $retry
            ? $request->retry(2, 250, fn (Throwable $e) => $e instanceof ConnectionException, throw: false)
            : $request;
    }
}
