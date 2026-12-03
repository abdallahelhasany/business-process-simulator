<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        $process = $this->route('process');

        return $process === null || $this->user()->can('update', $process);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'steps' => ['required', 'array', 'min:1', 'max:12'],
            'steps.*.name' => ['required', 'string', 'max:80'],
            'steps.*.capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'steps.*.min_minutes' => ['required', 'numeric', 'min:0', 'max:100000'],
            'steps.*.max_minutes' => ['required', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'steps.required' => 'Add at least one step.',
            'steps.*.name.required' => 'Every step needs a name.',
            'steps.*.capacity.min' => 'A step needs at least one server.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ((array) $this->input('steps', []) as $i => $step) {
                if (is_array($step) && is_numeric($step['min_minutes'] ?? null) && is_numeric($step['max_minutes'] ?? null)
                    && (float) $step['max_minutes'] < (float) $step['min_minutes']) {
                    $validator->errors()->add("steps.$i.max_minutes", 'The longest service time cannot be shorter than the shortest.');
                }
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('steps'))) {
            $this->merge(['steps' => array_values($this->input('steps'))]);
        }
    }
}
