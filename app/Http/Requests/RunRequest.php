<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('run', $this->route('process'));
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:120'],
            'case_count' => ['required', 'integer', 'min:1', 'max:2000'],
            'arrivals_per_hour' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'seed' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
