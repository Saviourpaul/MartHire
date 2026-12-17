<?php

namespace App\Http\Controllers;

use App\Models\Interview;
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
    public function __construct(private InterviewRoomPassService $passes) {}

    public function candidate(Request $request, Interview $interview): Response
    {
        abort_unless($interview->usesBuiltInRoom(), 404);
        abort_unless((int) $request->query('version') === $interview->version, 410, __('This interview was changed. Use the link in your latest invitation.'));

        // The lobby and room page arrive in Phase 1 slices 5–6.
        abort(404);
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
