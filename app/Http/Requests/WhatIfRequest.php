<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class WhatIfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('whatIf', $this->route('run'));
    }

    public function rules(): array
    {
        return [
            'capacities' => ['required', 'array', 'min:1'],
            'capacities.*' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $positions = $this->route('run')->stepStats()->pluck('position')->all();
            foreach (array_keys((array) $this->input('capacities', [])) as $key) {
                if (! in_array((int) $key, $positions, true)) {
                    $validator->errors()->add('capacities', 'Unknown step '.$key.'.');
                }
            }
            if (! $validator->errors()->any()) {
                $current = $this->route('run')->stepStats()->pluck('capacity', 'position')->all();
                $changed = collect($this->input('capacities'))->contains(fn ($v, $k) => (int) $v !== ($current[(int) $k] ?? null));
                if (! $changed) {
                    $validator->errors()->add('capacities', 'Change at least one capacity to compare.');
                }
            }
        }];
    }
}
