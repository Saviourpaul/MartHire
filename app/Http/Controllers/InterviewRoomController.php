<?php

namespace App\Http\Controllers;

use App\Enums\InterviewParticipantKind;
use App\Models\Interview;
use App\Policies\InterviewPolicy;
use App\Services\InterviewRoomAccess;
use App\Services\InterviewRoomPassService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Marthire Interview Room. The candidate arrives from the signed, versioned
 * link in the invitation (it does not sign anyone in); panelists arrive from the
 * workspace. Both ask for a room pass, which the join policy guards.
 */
class InterviewRoomController extends Controller
{
    public function __construct(
        private InterviewRoomPassService $passes,
        private InterviewRoomAccess $access,
    ) {}

    /** The candidate's room page, from the signed link in the invitation. */
    public function candidate(Request $request, Interview $interview): Response
    {
        abort_unless($request->user()->isApplicant(), 403);

        return $this->page($request, $interview, (int) $request->query('version'), [
            'passUrl' => route('interviews.room.pass', $interview),
            'chatUrl' => route('interviews.room.chat.index', $interview),
            'notesUrl' => null,
            'endUrl' => null,
            'removeUrl' => null,
        ]);
    }

    /** The panel's room page, from the workspace. */
    public function employer(Request $request, Interview $interview): Response
    {
        abort_if($request->user()->isApplicant(), 403);

        return $this->page($request, $interview, $interview->version, [
            'passUrl' => route('organisations.interviews.room.pass', $interview),
            'chatUrl' => route('organisations.interviews.room.chat.index', $interview),
            'notesUrl' => Gate::allows('viewNotes', $interview) ? route('organisations.interviews.notes.update', $interview) : null,
            'endUrl' => Gate::allows('moderate', $interview) ? route('organisations.interviews.room.end', $interview) : null,
            'removeUrl' => Gate::allows('moderate', $interview) ? route('organisations.interviews.room.remove', $interview) : null,
        ]);
    }

    /** Before the room opens, the page says when to come back instead of refusing. */
    /** @param array{passUrl: string, chatUrl: string, notesUrl: ?string, endUrl: ?string, removeUrl: ?string} $urls */
    private function page(Request $request, Interview $interview, int $version, array $urls): Response
    {
        Gate::authorize('viewRoom', [$interview, $version]);
        $join = Gate::inspect('join', [$interview, $version]);

        $user = $request->user();
        $timezone = $interview->timezone ?: config('app.timezone');
        $application = $interview->applicationForm;
        $kind = $this->access->kindFor($user, $interview);

        return response()->view('interviews.room', [
            'interview' => $interview,
            'version' => $version,
            ...$urls,
            'kind' => $kind,
            'isCandidate' => $kind === InterviewParticipantKind::Candidate,
            'displayName' => $kind === InterviewParticipantKind::Candidate
                ? trim($application->first_name.' '.$application->last_name)
                : trim($user->first_name.' '.$user->last_name),
            'job' => $application->job()->withoutGlobalScopes()->first(),
            'organizationName' => $interview->organization?->name,
            'panelNames' => $interview->panelists()->active()->with('user:id,first_name,last_name')->get()
                ->map(fn ($panelist) => trim($panelist->user?->first_name.' '.$panelist->user?->last_name))->filter()->values(),
            'isOpen' => $join->allowed(),
            'closedMessage' => in_array($join->code(), InterviewPolicy::ROOM_CLOSED_CODES, true) ? $join->message() : null,
            'opensAt' => $interview->joinWindowOpensAt()->setTimezone($timezone),
            'startsAt' => $interview->start_at->setTimezone($timezone),
            'endsAt' => $interview->end_at->setTimezone($timezone),
            'timezone' => $timezone,
            'earlyMinutes' => (int) config('interviews.room.join_early_minutes', 15),
            // The waiting page counts down against the server's clock, not the device's.
            'serverNow' => now(),
            'hasClosed' => now()->greaterThan($interview->joinWindowClosesAt()),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function candidatePass(Request $request, Interview $interview): JsonResponse
    {
        abort_unless($request->user()->isApplicant(), 403);

        return $this->pass($request, $interview);
    }

    public function employerPass(Request $request, Interview $interview): JsonResponse
    {
        abort_if($request->user()->isApplicant(), 403);

        return $this->pass($request, $interview);
    }

    private function pass(Request $request, Interview $interview): JsonResponse
    {
        $version = $request->validate(['version' => ['required', 'integer']])['version'];
        Gate::authorize('join', [$interview, (int) $version]);

        return response()->json($this->passes->issue($interview, $request->user()))
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache');
    }
}
