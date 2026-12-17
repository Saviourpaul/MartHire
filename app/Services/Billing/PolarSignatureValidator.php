<?php

namespace App\Services\Billing;

use Illuminate\Http\Request;
use Spatie\WebhookClient\SignatureValidator\SignatureValidator;
use Spatie\WebhookClient\WebhookConfig;
use StandardWebhooks\Webhook;
use Throwable;

/**
 * Polar signs webhooks with Standard Webhooks. Secrets created before
 * 8 September 2026 use Polar's older key derivation (the whole `whsec_…`
 * string base64-encoded), so both keys are tried, as Polar's Laravel guide does.
 * The library also rejects stale timestamps, which stops replays.
 */
class PolarSignatureValidator implements SignatureValidator
{
    public function isValid(Request $request, WebhookConfig $config): bool
    {
        $secret = trim((string) $config->signingSecret);
        if ($secret === '') {
            return false;
        }

        $headers = [
            'webhook-id' => (string) $request->header('webhook-id'),
            'webhook-timestamp' => (string) $request->header('webhook-timestamp'),
            'webhook-signature' => (string) $request->header('webhook-signature'),
        ];
        $body = (string) $request->getContent();

        foreach ([$secret, base64_encode($secret)] as $key) {
            try {
                (new Webhook($key))->verify($body, $headers);

                return true;
            } catch (Throwable) {
                // try the next key derivation
            }
        }

        return false;
    }
}
