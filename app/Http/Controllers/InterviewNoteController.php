<?php

namespace App\Http\Controllers;

use App\Models\Interview;
use App\Models\InterviewNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * A panelist's private notes on an interview. Always the signed-in person's
 * own note: there is no note id in the URL, so nobody can ask for another's.
 */
class InterviewNoteController extends Controller
{
    public function show(Request $request, Interview $interview): JsonResponse
    {
        Gate::authorize('viewNotes', $interview);

        return $this->respond($this->noteFor($request, $interview)?->body ?? '');
    }

    public function update(Request $request, Interview $interview): JsonResponse
    {
        Gate::authorize('writeNotes', $interview);
        $validated = $request->validate([
            // Tabs and line breaks are fine; other control characters are not. Shown as text, never HTML.
            'body' => ['present', 'nullable', 'string', 'max:20000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u'],
        ]);
        $body = (string) ($validated['body'] ?? '');

        $note = $this->noteFor($request, $interview) ?? tap(new InterviewNote, function (InterviewNote $note) use ($request, $interview): void {
            $note->organization_id = $interview->organization_id;
            $note->interview_id = $interview->id;
            $note->user_id = $request->user()->id;
        });
        $note->body = $body;
        $note->save();

        return $this->respond($body);
    }

    private function noteFor(Request $request, Interview $interview): ?InterviewNote
    {
        return InterviewNote::withoutGlobalScopes()->where('interview_id', $interview->id)
            ->where('user_id', $request->user()->id)->first();
    }

    private function respond(string $body): JsonResponse
    {
        return response()->json(['note' => ['body' => $body]])->header('Cache-Control', 'no-store, private');
    }
}
