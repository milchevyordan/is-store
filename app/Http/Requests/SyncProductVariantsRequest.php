<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SyncProductVariantsRequest extends FormRequest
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
        /** @var Product $product */
        $product = $this->route('product');

        return [
            'variants'      => ['required', 'array', 'min:1', 'max:500'],
            'variants.*.id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')
                    ->where('product_id', $product->id)
                    ->whereNull('deleted_at'),
            ],
            'variants.*.sku'                   => ['required', 'string', 'max:64', 'distinct:ignore_case'],
            'variants.*.price'                 => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variants.*.stock'                 => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active'             => ['required', 'boolean'],
            'variants.*.image'                 => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
            'variants.*.attribute_value_ids'   => ['sometimes', 'array'],
            'variants.*.attribute_value_ids.*' => ['integer', 'exists:attribute_values,id'],
        ];
    }
}
