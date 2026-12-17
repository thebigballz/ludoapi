<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class KycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_number' => ['required', 'string', 'min:5', 'max:30'],
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
