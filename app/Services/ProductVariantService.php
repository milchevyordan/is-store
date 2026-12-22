<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class ProductVariantService
{
    /**
     * Create the single "default" variant (no attribute values) for a product.
     *
     * @param Product $product
     * @param int     $stock
     */
    public function createDefaultVariant(Product $product, int $stock = 0): ProductVariant
    {
        return $product->variants()->create([
            'sku'       => $this->generateUniqueSku('P-' . $product->id),
            'price'     => null,
            'stock'     => $stock,
            'is_active' => true,
            'position'  => 0,
        ]);
    }

    /**
     * Sync the variants of a product with the submitted list.
     * Rows with an id are updated, rows without are created, missing rows are soft-deleted
     * (they may be referenced by past orders).
     *
     * @param  array<int, array<string, mixed>> $variants validated variants payload
     * @param  Product                          $product
     * @return Collection<int, ProductVariant>
     */
    public function sync(Product $product, array $variants): Collection
    {
        $existing = $product->variants()->get()->keyBy('id');
        $kept = collect();

        // validated() can return rows out of order (it is built rule by rule), so sort by the submitted index.
        ksort($variants);

        foreach (array_values($variants) as $position => $data) {
            $variant = isset($data['id']) ? $existing->get((int) $data['id']) : null;
            $variant ??= new ProductVariant(['product_id' => $product->id]);

            $variant->fill([
                'sku'       => $data['sku'],
                'price'     => $data['price'] ?? null,
                'stock'     => (int) $data['stock'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'position'  => $position,
            ]);

            if (($data['image'] ?? null) instanceof UploadedFile) {
                $variant->image = $data['image']->store('', 'public');
            }

            $variant->save();
            $variant->attributeValues()->sync($data['attribute_value_ids'] ?? []);

            $kept->push($variant);
        }

        $product->variants()->whereNotIn('id', $kept->pluck('id'))->delete();

        (new CacheService())->clearProductCache();

        return $kept;
    }

    /**
     * Attributes with values, shaped for the admin variant editor.
     */
    public function attributesForEditor(): Collection
    {
        return Attribute::with('values:id,attribute_id,value,position')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Return the given sku, or the sku with a numeric suffix if it is already taken.
     *
     * @param string $base
     */
    public function generateUniqueSku(string $base): string
    {
        $sku = $base;
        $suffix = 1;

        while (ProductVariant::withTrashed()->where('sku', $sku)->exists()) {
            $sku = $base . '-' . $suffix++;
        }

        return $sku;
    }
}
