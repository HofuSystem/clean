<?php

namespace App\Support;

use Core\Products\Models\Product;
use Core\Products\Models\ProductVariant;
use Illuminate\Support\Facades\Schema;

class WebsiteBagPrices
{
    /** Existing bag-to-product associations; a missing product has no displayed price. */
    private const EXTRA_PRODUCTS = [22 => 310, 23 => 323, 221 => 329, 318 => 409];

    public static function extraPrices(): array
    {
        // Legacy extra-piece products do not describe a bag with active variants.
        $variantBags = Schema::hasTable('product_variants')
            ? ProductVariant::query()->where('status', 'active')->whereIn('product_id', array_keys(self::EXTRA_PRODUCTS))
                ->distinct()->pluck('product_id')->all()
            : [];
        $prices = Product::query()->where('status', 'active')
            ->whereIn('id', array_values(self::EXTRA_PRODUCTS))->pluck('price', 'id');

        $result = [];
        foreach (self::EXTRA_PRODUCTS as $bagId => $productId) {
            if (! in_array($bagId, $variantBags) && $prices->has($productId) && $prices[$productId] !== null) {
                $result[$bagId] = $prices[$productId];
            }
        }

        return $result;
    }

    /** Options follow the app's active variant order; legacy products retain their current price. */
    public static function options(Product $bag, array $legacyExtraPrices): array
    {
        $variants = $bag->relationLoaded('variants') ? $bag->variants->where('status', 'active') : collect();
        if ($variants->isNotEmpty()) {
            return $variants->map(fn ($variant) => [
                'price' => $variant->price,
                'pieces_count' => $variant->pieces_count,
                'extra_piece_price' => $variant->extra_piece_price,
                'is_variant' => true,
            ])->values()->all();
        }

        return [[
            'price' => $bag->price,
            'pieces_count' => null,
            'extra_piece_price' => $legacyExtraPrices[$bag->id] ?? null,
            'is_variant' => false,
        ]];
    }
}
