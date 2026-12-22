<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'count_type' => ['required', Rule::in(['manual', 'storage'])],
            'expected_stock' => ['required', 'integer', 'min:0'],
            'quantity' => ['required_if:count_type,manual', 'integer', 'min:0'],
            'expected_stocks' => ['required_if:count_type,storage', 'array'],
            'expected_stocks.*' => ['required', 'integer', 'min:0', 'max:999999'],
            'quantities' => ['required_if:count_type,storage', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'count_type' => __('Inventurart'),
            'expected_stock' => __('bisheriger Bestand'),
            'quantity' => __('gezählter Bestand'),
            'expected_stocks.*' => __('bisheriger Lagerplatzbestand'),
            'quantities.*' => __('gezählter Lagerplatzbestand'),
        ];
    }
}