<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;

/**
 * Cookie based cart. The cart is a map of variant id => ['quantity' => int].
 * Prices and stock always come from the database, never from the cookie.
 */
class CartService
{
    /**
     * Versioned name: the previous cart cookie was keyed by product id.
     */
    protected string $cookieName = 'cart_v2';

    protected int $cookieLifetime = 10080; // 7 days

    /**
     * Context cart.
     *
     * @var array<int, array{quantity: int}>
     */
    private array $cart = [];

    /**
     * Memoized purchasable variants that are in the cart.
     */
    private ?Collection $cartItems = null;

    /**
     * Create a new CartService instance.
     */
    public function __construct()
    {
        $this->setCart();
    }

    /**
     * Read and sanitize the cart from the cookie.
     */
    public function setCart(): self
    {
        $decoded = json_decode((string) Cookie::get($this->cookieName, '[]'), true);

        $this->cart = [];

        foreach (is_array($decoded) ? $decoded : [] as $variantId => $item) {
            $quantity = (int) ($item['quantity'] ?? 0);

            if ((int) $variantId > 0 && $quantity > 0) {
                $this->cart[(int) $variantId] = ['quantity' => $quantity];
            }
        }

        $this->cartItems = null;

        return $this;
    }

    /**
     * Get the value of cart.
     *
     * @return array<int, array{quantity: int}>
     */
    public function getCart(): array
    {
        return $this->cart;
    }

    /**
     * Get the number of items in the cart.
     */
    public function getCartItemsCount(): int
    {
        return array_sum(array_column($this->cart, 'quantity'));
    }

    /**
     * Get the purchasable variants that are in the cart.
     *
     * @return Collection<int, ProductVariant>
     */
    public function getCartItems(): Collection
    {
        return $this->cartItems ??= ProductVariant::purchasable()
            ->whereIn('id', array_keys($this->cart))
            ->with(['product.category:id,title', 'attributeValues.attribute:id,name'])
            ->get();
    }

    /**
     * Calculate the total price of the cart.
     */
    public function getCartTotalPrice(): float
    {
        return round($this->getCartItems()->sum(
            fn (ProductVariant $variant) => $variant->effectivePrice() * $this->cart[$variant->id]['quantity']
        ), 2);
    }

    /**
     * Add one unit of a variant to the cart.
     *
     * @param  array               $validatedRequest
     * @throws ValidationException
     */
    public function addVariant(array $validatedRequest): static
    {
        $variantId = (int) $validatedRequest['variant_id'];
        $variant = ProductVariant::purchasable()->find($variantId);

        $quantity = ($this->cart[$variantId]['quantity'] ?? 0) + 1;

        $this->ensureAvailable($variant, $quantity, 'variant_id');

        $this->cart[$variantId] = ['quantity' => $quantity];
        $this->persist();

        return $this;
    }

    /**
     * Set the quantity of a variant in the cart. Zero removes it.
     *
     * @param  array               $validatedRequest
     * @throws ValidationException
     */
    public function changeQuantity(array $validatedRequest): static
    {
        $variantId = (int) $validatedRequest['variant_id'];
        $quantity = (int) $validatedRequest['quantity'];

        if (! isset($this->cart[$variantId])) {
            throw ValidationException::withMessages(['variant_id' => 'This item is not in your cart.']);
        }

        if ($quantity === 0) {
            return $this->removeVariant($validatedRequest);
        }

        $this->ensureAvailable(ProductVariant::purchasable()->find($variantId), $quantity, 'quantity');

        $this->cart[$variantId] = ['quantity' => $quantity];
        $this->persist();

        return $this;
    }

    /**
     * Remove a variant from the cart.
     *
     * @param array $validatedRequest
     */
    public function removeVariant(array $validatedRequest): static
    {
        unset($this->cart[(int) $validatedRequest['variant_id']]);
        $this->persist();

        return $this;
    }

    /**
     * Drop items whose variant was deleted or deactivated since it was added.
     */
    public function pruneUnavailable(): static
    {
        $availableIds = $this->getCartItems()->pluck('id')->all();
        $staleIds = array_diff(array_keys($this->cart), $availableIds);

        if ($staleIds !== []) {
            foreach ($staleIds as $id) {
                unset($this->cart[$id]);
            }

            $this->persist();
        }

        return $this;
    }

    /**
     * Clear the cart.
     */
    public function clearCart(): void
    {
        $this->cart = [];
        $this->cartItems = null;

        Cookie::queue(Cookie::forget($this->cookieName));
    }

    /**
     * Save the order. Must run inside a database transaction: the variant rows are
     * locked so that two concurrent checkouts cannot oversell the same stock.
     *
     * @param  array               $validatedRequest
     * @throws ValidationException
     */
    public function saveOrder(array $validatedRequest): Order
    {
        if ($this->cart === []) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $variants = ProductVariant::purchasable()
            ->whereIn('id', array_keys($this->cart))
            ->with(['product', 'attributeValues.attribute:id,name'])
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($this->cart as $variantId => $item) {
            $this->ensureAvailable($variants->get($variantId), $item['quantity'], 'cart');
        }

        $order = new Order();
        $order->fill($validatedRequest);
        $order->total_price = round($variants->sum(
            fn (ProductVariant $variant) => $variant->effectivePrice() * $this->cart[$variant->id]['quantity']
        ), 2);
        $order->save();

        foreach ($this->cart as $variantId => $item) {
            $variant = $variants->get($variantId);

            $orderProduct = new OrderProduct();
            $orderProduct->order_id = $order->id;
            $orderProduct->product_id = $variant->product_id;
            $orderProduct->product_variant_id = $variant->id;
            $orderProduct->sku = $variant->sku;
            $orderProduct->variant_label = $variant->label() ?: null;
            $orderProduct->quantity = $item['quantity'];
            $orderProduct->price = $variant->effectivePrice();
            $orderProduct->save();

            $variant->decrement('stock', $item['quantity']);
        }

        (new CacheService())->clearProductCache();

        return $order;
    }

    /**
     * Throw a validation error if the variant cannot be bought in the given quantity.
     *
     * @param  ?ProductVariant     $variant
     * @param  int                 $quantity
     * @param  string              $errorKey
     * @throws ValidationException
     */
    private function ensureAvailable(?ProductVariant $variant, int $quantity, string $errorKey): void
    {
        if (! $variant) {
            throw ValidationException::withMessages([$errorKey => 'One of the products is no longer available.']);
        }

        if ($variant->stock < $quantity) {
            $name = trim(($variant->product?->title ?? '') . ' ' . $variant->label());

            throw ValidationException::withMessages([$errorKey => $variant->stock === 0 ? "{$name} is out of stock." : "Only {$variant->stock} of {$name} left in stock."]);
        }
    }

    /**
     * Write the cart to the cookie.
     */
    private function persist(): void
    {
        $this->cartItems = null;

        Cookie::queue($this->cookieName, json_encode($this->cart, \JSON_FORCE_OBJECT), $this->cookieLifetime);
    }
}
