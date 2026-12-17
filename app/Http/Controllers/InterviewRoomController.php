<?php

namespace App\Http\Controllers;

use App\Models\Interview;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The candidate's entry to the Marthire Interview Room, reached from the signed,
 * versioned link in the invitation. The link does not authenticate: the route
 * requires sign-in, and the join policy decides access.
 */
class InterviewRoomController extends Controller
{
    public function candidate(Request $request, Interview $interview): Response
    {
        abort_unless($interview->usesBuiltInRoom(), 404);
        abort_unless((int) $request->query('version') === $interview->version, 410, __('This interview was changed. Use the link in your latest invitation.'));

        // The lobby, join policy and room passes arrive in Phase 1 slices 4–6.
        abort(404);
    }
}
