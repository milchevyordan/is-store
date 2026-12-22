<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Http\Requests\ChangeCartQuantityRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\ProductVariantResource;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CartController extends Controller
{
    /**
     * Return the cart order page.
     */
    public function index(): Response
    {
        $cartService = (new CartService())->pruneUnavailable();

        return Inertia::render('Order', [
            'cartItems'  => ProductVariantResource::collection($cartService->getCartItems())->resolve(),
            'cart'       => (object) $cartService->getCart(),
            'totalPrice' => $cartService->getCartTotalPrice(),
        ]);
    }

    /**
     * Add a product variant to the cart.
     *
     * @param CartRequest $request
     */
    public function addProduct(CartRequest $request): RedirectResponse
    {
        (new CartService())->addVariant($request->validated());

        return redirect()->route('cart.index');
    }

    /**
     * Change the quantity of a variant in the cart.
     *
     * @param ChangeCartQuantityRequest $request
     */
    public function changeQuantity(ChangeCartQuantityRequest $request): RedirectResponse
    {
        (new CartService())->changeQuantity($request->validated());

        return redirect()->back();
    }

    /**
     * Remove a variant from the cart.
     *
     * @param CartRequest $request
     */
    public function removeFromCart(CartRequest $request): RedirectResponse
    {
        (new CartService())->removeVariant($request->validated());

        return redirect()->route('cart.index');
    }

    /**
     * Save the order in a database.
     *
     * @param  StoreOrderRequest   $request
     * @throws ValidationException
     */
    public function saveOrder(StoreOrderRequest $request): RedirectResponse
    {
        $cartService = new CartService();

        DB::beginTransaction();

        try {
            $cartService->saveOrder($request->validated());

            DB::commit();
        } catch (ValidationException $e) {
            DB::rollBack();

            throw $e;
        } catch (Throwable $th) {
            DB::rollBack();

            Log::error($th->getMessage(), ['exception' => $th]);

            return redirect()->back()->withErrors(['Error saving order.']);
        }

        $cartService->clearCart();

        return redirect()->route('home')->with('success', 'Order saved successfully!');
    }
}
