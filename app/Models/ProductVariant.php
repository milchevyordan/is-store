<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'sku',
        'price',
        'stock',
        'is_active',
        'position',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price'     => 'decimal:2',
        'stock'     => 'integer',
        'is_active' => 'boolean',
        'position'  => 'integer',
    ];

    /**
     * Return the product of the variant.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Return the attribute values that define this variant (e.g. Size: M, Color: Red).
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    /**
     * Only variants that can be bought: active and belonging to a non-deleted product.
     *
     * @param Builder $query
     */
    public function scopePurchasable(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('product');
    }

    /**
     * The price a customer pays: the variant override or the product base price.
     */
    public function effectivePrice(): float
    {
        return (float) ($this->price ?? $this->product?->price ?? 0);
    }

    /**
     * Human-readable label, e.g. "Size: M / Color: Red". Empty for a default variant.
     */
    public function label(): string
    {
        return $this->attributeValues
            ->sortBy(fn (AttributeValue $value) => $value->attribute?->name)
            ->map(fn (AttributeValue $value) => "{$value->attribute?->name}: {$value->value}")
            ->implode(' / ');
    }
}
