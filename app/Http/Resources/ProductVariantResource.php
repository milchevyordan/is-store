<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Storefront / cart representation of a variant.
 *
 * @mixin ProductVariant
 */
class ProductVariantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request              $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'product_id'          => $this->product_id,
            'sku'                 => $this->sku,
            'price'               => $this->effectivePrice(),
            'stock'               => $this->stock,
            'image'               => $this->image ?? $this->product?->image,
            'label'               => $this->label(),
            'attribute_value_ids' => $this->attributeValues->pluck('id')->values(),
            'product'             => $this->whenLoaded('product', fn () => [
                'id'       => $this->product->id,
                'title'    => $this->product->title,
                'slug'     => $this->product->slug,
                'image'    => $this->product->image,
                'category' => $this->product->category?->only(['id', 'title']),
            ]),
        ];
    }
}
