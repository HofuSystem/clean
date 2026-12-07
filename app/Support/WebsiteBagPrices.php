<?php

namespace App\Support;

use Core\Products\Models\Product;

class WebsiteBagPrices
{
    /** Existing bag-to-product associations; a missing product has no displayed price. */
    private const EXTRA_PRODUCTS = [22 => 310, 23 => 323, 221 => 329, 318 => 409];

    public static function extraPrices(): array
    {
        $prices = Product::query()->where('status', 'active')
            ->whereIn('id', array_values(self::EXTRA_PRODUCTS))->pluck('price', 'id');

        $result = [];
        foreach (self::EXTRA_PRODUCTS as $bagId => $productId) {
            if ($prices->has($productId) && $prices[$productId] !== null) {
                $result[$bagId] = $prices[$productId];
            }
        }

        return $result;
    }
}
