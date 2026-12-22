<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SyncProductVariantsRequest;
use App\Models\Product;
use App\Services\ProductVariantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductVariantController extends Controller
{
    /**
     * Replace the variants of the product with the submitted list.
     *
     * @param SyncProductVariantsRequest $request
     * @param Product                    $product
     */
    public function sync(SyncProductVariantsRequest $request, Product $product): RedirectResponse
    {
        DB::beginTransaction();

        try {
            (new ProductVariantService())->sync($product, $request->validated('variants'));

            DB::commit();

            return redirect()->back()->with('success', 'Variants successfully saved.');
        } catch (Throwable $th) {
            DB::rollBack();

            Log::error($th->getMessage(), ['exception' => $th]);

            return redirect()->back()->withErrors(['Error saving variants.']);
        }
    }
}
