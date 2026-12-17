<?php

namespace App\Http\Requests;

use App\Enums\InterviewPanelRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddInterviewPanelistRequest extends FormRequest
{
    /** The policy check runs in InterviewPanelService::add, inside its transaction. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer'],
            'role' => ['required', Rule::enum(InterviewPanelRole::class)],
        ];
    }
}
