<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'base' => ['required', 'integer', 'exists:simulation_runs,id'],
            'other' => ['required', 'integer', 'different:base', 'exists:simulation_runs,id'],
        ];
    }
}
