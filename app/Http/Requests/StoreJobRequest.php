<?php

namespace App\Http\Requests;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Services\JobCountryService;
use App\Support\JobDescription;
use App\Support\OrganizationContext;
use App\Http\Requests\Concerns\ValidatesJobScreeningQuestions;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class StoreJobRequest extends FormRequest
{
    use ValidatesJobScreeningQuestions;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Job::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'company' => app(OrganizationContext::class)->organization()?->name,
            'requires_identity_document' => $this->boolean('requires_identity_document'),
        ]);

        if (! $this->boolean('requires_identity_document')) {
            $this->merge(['identity_requirement_reason' => null]);
        }
        $this->normalizeScreeningQuestionDefinitions();

        if (is_string($this->input('country_code'))) {
            $this->merge(['country_code' => strtoupper(trim($this->input('country_code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => [
                'bail', 'required', 'string', 'max:'.JobDescription::MAX_LENGTH,
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! app(JobDescription::class)->hasText($value)) {
                        $fail('The description must contain text about the role.');
                    }
                },
            ],
            'company' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'country_code' => ['bail', 'required', 'string', 'size:2', Rule::in(array_keys(app(JobCountryService::class)->all()))],
            'employment_type' => ['required', 'string', Rule::in(array_keys(Job::employmentTypeOptions()))],
            'workplace_type' => ['required', 'string', Rule::in(array_keys(Job::workplaceTypeOptions()))],
            'logo' => $this->hasFile('logo')
                ? ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp', 'gif'])->max(2048)]
                // The stored path is always chosen by the server. Accepting a
                // string here would let a client point the job at (and later
                // delete) any file on the shared public disk.
                : ['prohibited'],
            'requires_identity_document' => ['required', 'boolean'],
            'identity_requirement_reason' => [
                Rule::requiredIf(fn (): bool => $this->boolean('requires_identity_document')),
                Rule::prohibitedIf(fn (): bool => ! $this->boolean('requires_identity_document')),
                'nullable', 'string', 'min:10', 'max:255',
            ],
            'start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:start_date', 'after_or_equal:today'],
            'action' => ['required', Rule::in(['publish', 'save_draft'])],
            ...$this->screeningQuestionRules(allowExisting: false),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateScreeningQuestionOwnership($validator, allowExisting: false));
    }

    public function resolvedStatus(): JobStatus
    {
        return $this->input('action') === 'save_draft' ? JobStatus::Draft : JobStatus::Open;
    }
}
