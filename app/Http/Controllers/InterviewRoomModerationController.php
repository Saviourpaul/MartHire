<?php

namespace App\Http\Controllers;

use App\Models\Interview;
use App\Services\InterviewRoomModeration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** End the interview or remove someone. Permission is checked before input is validated. */
class InterviewRoomModerationController extends Controller
{
    public function __construct(private InterviewRoomModeration $moderation) {}

    public function end(Request $request, Interview $interview): JsonResponse
    {
        Gate::authorize('endRoom', $interview);

        $this->moderation->end($interview, $request->user());

        return response()->json(['ended' => true])->header('Cache-Control', 'no-store, private');
    }

    public function remove(Request $request, Interview $interview): JsonResponse
    {
        Gate::authorize('removeFromRoom', $interview);
        $validated = $request->validate([
            // Room identities are a kind letter and a ULID; they carry no names or ids.
            'identity' => ['required', 'string', 'max:64', 'regex:/^[cpm]_[0-9A-HJKMNP-TV-Z]{26}$/'],
        ]);

        $this->moderation->remove($interview, $request->user(), $validated['identity']);

        return response()->json(['removed' => true])->header('Cache-Control', 'no-store, private');
    }
}
