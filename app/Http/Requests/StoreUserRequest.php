<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            // Nigerian NUBAN account numbers are 10 digits.
            'bank_account_number' => ['required', 'digits:10'],
            'bank_code' => ['required', 'string', 'max:10'],
        ];
    }
}
