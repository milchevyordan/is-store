<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAttributeRequest extends FormRequest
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
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        /** @var Attribute $attribute */
        $attribute = $this->route('attribute');

        return [
            'name'        => ['required', 'string', 'max:255', Rule::unique('attributes', 'name')->ignore($attribute->id)],
            'values'      => ['present', 'array'],
            'values.*.id' => [
                'nullable',
                'integer',
                Rule::exists('attribute_values', 'id')->where('attribute_id', $attribute->id),
            ],
            'values.*.value' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
        ];
    }

    /**
     * Custom attribute names for validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'values.*.value' => 'value',
        ];
    }
}
