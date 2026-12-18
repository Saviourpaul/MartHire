<?php

namespace App\Http\Controllers;

use App\Enums\InterviewPanelRole;
use App\Http\Requests\AddInterviewPanelistRequest;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\User;
use App\Services\InterviewPanelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InterviewPanelController extends Controller
{
    public function __construct(private InterviewPanelService $panel) {}

    public function store(AddInterviewPanelistRequest $request, Interview $interview): RedirectResponse
    {
        Gate::authorize('managePanel', $interview);
        $member = User::query()->find($request->integer('user_id'))
            ?? throw ValidationException::withMessages(['user_id' => __('Choose an active team member who can see this candidate.')]);

        $this->panel->add($interview, $request->user(), $member, InterviewPanelRole::from($request->string('role')->value()));

        return $this->back($interview, __('Panelist added.'));
    }

    public function destroy(InterviewPanelist $interviewPanelist): RedirectResponse
    {
        $interview = $interviewPanelist->interview;
        Gate::authorize('managePanel', $interview);
        $this->panel->remove($interviewPanelist, request()->user());

        return $this->back($interview, __('Panelist removed. They can no longer join this interview.'));
    }

    private function back(Interview $interview, string $message): RedirectResponse
    {
        return redirect()->to(route('organisations.candidates.show', ['applicationForm' => $interview->application_form_id, 'tab' => 'interviews']).'#interview-panel-'.$interview->id)
            ->with('success', $message);
    }
}
