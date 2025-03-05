<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'required|string|min:8|max:15|unique:users,phone_number',
            'country' => 'required|string|max:100',
            'feedback' => 'nullable|string|max:1000',
            'password' => 'required|string|min:8|confirmed',
            'terms_accepted' => 'required|accepted',
        ];
    }
    public function messages(): array
    {
        return [
            'name.required' => __('auth.name_required'),
            'email.required' => __('auth.email_required'),
            'email.email' => __('auth.email_invalid'),
            'email.unique' => __('auth.email_exists'),
            'phone_number.unique' => __('auth.phone_number_exists'),
            'phone_number.required' => __('auth.phone_required'),
            'country.required' => __('auth.country_required'),
            'password.required' => __('auth.password_required'),
            'password.confirmed' => __('auth.password_mismatch'),
            'terms_accepted.required' => __('auth.terms_required'),
            'terms_accepted.accepted' => __('auth.terms_must_be_accepted'),
        ];
    }
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => 0,
            'message' => __('auth.validation_failed'),
            'result' => ['errors' => $validator->errors()],
        ], 422));
    }
}
