<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\ProductVariantResource;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\ProductRepository;
use App\Services\ProductFrontService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show welcome page.
     */
    public function index(): Response
    {
        return Inertia::render('Welcome', [
            'offerings' => ProductRepository::getOfferings(),
        ]);
    }

    /**
     * Show all the products in one page.
     */
    public function products(): Response
    {
        $products = ProductRepository::getPaginatedWithCategory();

        return Inertia::render('ProductsList', [
            'products' => Inertia::merge(fn () => $products->items()),
            'current'  => $products->currentPage(),
            'last'     => $products->lastPage(),
        ]);
    }

    /**
     * Show the specific product page with its purchasable variants.
     *
     * @param string $slug
     */
    public function product(string $slug): Response
    {
        $product = Product::with('category')->where('slug', $slug)->firstOrFail();

        $variants = $product->variants()
            ->where('is_active', true)
            ->with('attributeValues.attribute:id,name')
            ->get()
            ->each(fn (ProductVariant $variant) => $variant->setRelation('product', $product));

        // Selectable options, e.g. [{id, name: "Size", values: [{id, value: "M"}]}]
        $options = $variants
            ->flatMap(fn (ProductVariant $variant) => $variant->attributeValues)
            ->unique('id')
            ->sortBy([['attribute.name', 'asc'], ['position', 'asc'], ['id', 'asc']])
            ->groupBy('attribute_id')
            ->map(fn ($values) => [
                'id'     => $values->first()->attribute->id,
                'name'   => $values->first()->attribute->name,
                'values' => $values->map(fn (AttributeValue $value) => $value->only(['id', 'value']))->values(),
            ])
            ->values();

        return Inertia::render('Product', [
            'product'           => $product,
            'variants'          => ProductVariantResource::collection($variants)->resolve(),
            'options'           => $options,
            'selectedVariantId' => request()->integer('variant') ?: null,
        ]);
    }

    public function categories(): Response
    {
        return Inertia::render('CategoriesList', [
            'categories' => fn () => Category::all(),
            ...ProductFrontService::getPaginatedByCategory(),
        ]);
    }
}
