<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handle Workable webhook callbacks.
 *
 * Workable sends an X-Workable-Signature header (HMAC-SHA256 of the raw body
 * using the webhook secret). We verify it before processing any payload.
 */
class WorkableWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = Config::get('workable.webhook_secret');
        if (! $secret) {
            Log::error('Workable webhook received but WORKABLE_WEBHOOK_SECRET is not configured');
            return response()->json(['error' => 'Webhook not configured'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $signature = $request->header('X-Workable-Signature');
        if (! $signature) {
            Log::warning('Workable webhook missing X-Workable-Signature header', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            return response()->json(['error' => 'Missing signature'], Response::HTTP_BAD_REQUEST);
        }

        $payload = $request->getContent();
        if (! $this->verifySignature($payload, $signature, $secret)) {
            Log::warning('Workable webhook signature verification failed', [
                'ip' => $request->ip(),
                'provided_signature' => $signature,
            ]);
            return response()->json(['error' => 'Invalid signature'], Response::HTTP_UNAUTHORIZED);
        }

        $event = $request->header('X-Workable-Event');
        $data = $request->json()->all();

        Log::info('Workable webhook received', [
            'event' => $event,
            'account' => $data['account'] ?? null,
            'action' => $data['action'] ?? null,
        ]);

        // Handle specific events
        match ($event) {
            'candidate_created' => $this->handleCandidateCreated($data),
            'candidate_updated' => $this->handleCandidateUpdated($data),
            'job_published' => $this->handleJobPublished($data),
            'job_unpublished' => $this->handleJobUnpublished($data),
            'job_updated' => $this->handleJobUpdated($data),
            default => Log::info('Workable webhook event not handled', ['event' => $event]),
        };

        return response()->json(['received' => true]);
    }

    private function verifySignature(string $payload, string $signature, string $secret): bool
    {
        $expected = 'sha256='.hash_hmac('sha256', $payload, $secret);
        return Str::startsWith($signature, 'sha256=') && hash_equals($expected, $signature);
    }

    private function handleCandidateCreated(array $data): void
    {
        // TODO: Update local application status to 'submitted' with workable_candidate_id
        // Match by email + job shortcode from data['candidate']
    }

    private function handleCandidateUpdated(array $data): void
    {
        // TODO: Sync candidate status changes
    }

    private function handleJobPublished(array $data): void
    {
        // TODO: Trigger job sync for this account
    }

    private function handleJobUnpublished(array $data): void
    {
        // TODO: Mark local job as closed
    }

    private function handleJobUpdated(array $data): void
    {
        // TODO: Update local job details
    }
}