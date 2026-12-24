<?php

namespace App\Support;

use Core\Products\Models\Product;
use Core\Products\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WebsiteBagPrices
{
    public const CATEGORY_SLUG = 'economic-bags';

    /** Existing bag-to-product associations; a missing product has no displayed price. */
    private const EXTRA_PRODUCTS = [22 => 310, 23 => 323, 221 => 329, 318 => 409];

    public static function catalog(bool $includePopularity = true): array
    {
        $relations = ['translations'];
        if (Schema::hasTable('product_variants')) {
            $relations['variants'] = fn ($query) => $query->where('status', 'active');
        }

        $bags = Product::query()->with($relations)
            ->where('status', 'active')->where('is_package', true)
            ->whereHas('category', fn ($query) => $query->where('slug', self::CATEGORY_SLUG)
                ->where('status', 'active')->whereNull('parent_id'))
            ->orderBy('price')->orderBy('id')->get();

        $mostOrderedBagId = !$includePopularity || $bags->isEmpty() ? null : DB::table('order_items')
            ->whereIn('product_id', $bags->modelKeys())
            ->groupBy('product_id')
            ->orderByRaw('SUM(quantity) DESC')->orderBy('product_id')
            ->value('product_id');

        return ['bags' => $bags, 'extraPrices' => self::extraPrices(), 'mostOrderedBagId' => $mostOrderedBagId];
    }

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

    public static function titleAndCapacity(string $name): array
    {
        if (preg_match('/^(.+?)\s*[-–—]\s*(\p{Nd}+\s*(?:قطعة|قطع|pieces?|pcs\.?|items?))\s*$/iu', $name, $parts)) {
            return [trim($parts[1]), $parts[2]];
        }

        return [$name, null];
    }

    public static function description(?string $description): string
    {
        $parts = preg_split('/\s+[-–—]\s+/u', trim((string) $description));
        if (count($parts) > 1 && preg_match('/إضاف|اضاف|additional|extra/iu', end($parts))
            && preg_match('/\p{Nd}/u', end($parts))) {
            array_pop($parts);
        } else {
            return (string) $description;
        }

        return implode(' - ', $parts);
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
            ])->values()->all();
        }

        return [[
            'price' => $bag->price,
            'pieces_count' => null,
            'extra_piece_price' => $legacyExtraPrices[$bag->id] ?? null,
        ]];
    }
}
