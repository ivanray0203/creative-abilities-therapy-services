<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Admin "Add Onboarding Applicant" form, for candidates already onboarding
 * on the clinic's old system. Asks only for what onboarding needs: who they
 * are, the position (which sets the required documents) and the agreed
 * rate. The SIN is optional, for when the old system already holds it.
 *
 * The email must not belong to an account yet: an existing staff member
 * would otherwise be pushed back into onboarding.
 */
class StoreOnboardingApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'position_id' => ['required', 'integer', 'exists:careers,id'],
            'hourly_rate' => ['required', 'numeric', 'min:0', 'max:9999'],
            'start_date' => ['nullable', 'date'],
            'sin_number' => ['nullable', 'string', 'regex:/^\d{3}[\s-]?\d{3}[\s-]?\d{3}$/'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has a portal account. Manage that person from the Team page.',
            'position_id.required' => 'Choose the position they are onboarding for.',
            'sin_number.regex' => 'Enter a 9-digit SIN.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'position_id' => 'position',
            'sin_number' => 'SIN',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }
}
