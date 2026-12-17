<?php

namespace App\Http\Controllers;

use App\Models\Interview;
use App\Services\InterviewRoomAccess;
use App\Services\InterviewRoomChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Room chat for the candidate (their own routes) and the panel (workspace
 * routes). Permission is checked before input is validated, so nobody outside
 * the room learns anything from validation errors.
 */
class InterviewRoomChatController extends Controller
{
    /** Tabs and line breaks are fine; other control characters are not. Shown as text, never HTML. */
    private const BODY_RULES = ['required', 'string', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'];

    public function __construct(
        private InterviewRoomChat $chat,
        private InterviewRoomAccess $access,
    ) {}

    public function candidateIndex(Request $request, Interview $interview): JsonResponse
    {
        abort_unless($request->user()->isApplicant(), 403);

        return $this->index($request, $interview, (int) $request->query('version'));
    }

    public function candidateStore(Request $request, Interview $interview): JsonResponse
    {
        abort_unless($request->user()->isApplicant(), 403);

        return $this->store($request, $interview, (int) $request->input('version'));
    }

    public function employerIndex(Request $request, Interview $interview): JsonResponse
    {
        abort_if($request->user()->isApplicant(), 403);

        return $this->index($request, $interview, $interview->version);
    }

    public function employerStore(Request $request, Interview $interview): JsonResponse
    {
        abort_if($request->user()->isApplicant(), 403);

        return $this->store($request, $interview, (int) $request->input('version'));
    }

    private function index(Request $request, Interview $interview, int $version): JsonResponse
    {
        Gate::authorize('chat', [$interview, $version]);
        $participant = $this->access->activeParticipant($request->user(), $interview);

        return $this->noStore(response()->json([
            'messages' => $this->chat->history($participant)
                ->map(fn ($message) => $this->chat->present($message, $request->user()))->all(),
        ]));
    }

    private function store(Request $request, Interview $interview, int $version): JsonResponse
    {
        Gate::authorize('chat', [$interview, $version]);
        $validated = $request->validate(['version' => ['required', 'integer'], 'body' => self::BODY_RULES]);
        $participant = $this->access->activeParticipant($request->user(), $interview);

        $message = $this->chat->post($interview, $request->user(), $participant, $validated['body']);

        return $this->noStore(response()->json(['message' => $this->chat->present($message, $request->user())], 201));
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'no-store, private');
    }
}
