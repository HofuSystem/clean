<?php

namespace App\Support;

use Core\Categories\Models\Category;
use Illuminate\Support\Collection;

class WebsitePrices
{
    public static function categories(?string $slug = null): Collection
    {
        // The economic-bag panel uses the same catalog as the homepage.
        $productRelations = ['products' => function ($q) {
            $q->where('status', 'active');
        }, 'translations', 'products.translations', 'products.subCategory.translations'];

        return Category::with($productRelations)
            ->when($slug, fn ($query) => $query->where('slug', $slug))
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereIn('type', ['clothes'])
                    ->orWhereIn('slug', ['carpets-furnishings', WebsiteBagPrices::CATEGORY_SLUG]);
            })
            ->whereNull('parent_id')
            ->get();
    }

    public static function thobeWashPrices(bool $arabic): array
    {
        $prices = [];
        foreach (self::categories('mens-laundry') as $category) {
            foreach (self::rows($category, $arabic) as [$name, $wash]) {
                if ($wash && preg_match('/\b(?:(?:ال)?ثوب|thobe|thawb)\b/iu', $name)) {
                    $prices[$name] = $wash->price;
                }
            }
        }

        return $prices;
    }

    public static function rows($category, bool $isRtl): iterable
    {
        $filteredProducts = $category->products->filter(function ($p) {
            $n = mb_strtolower($p->name);

            return $p->price > 0 && ! str_contains($n, 'استرداد') && ! str_contains($n, 'رسوم') && ! str_contains($n, 'fee');
        });

        $groupedProducts = $filteredProducts->groupBy(function ($p) use ($isRtl) {
            if ($isRtl) {
                $arName = $p->translate('ar') ? $p->translate('ar')->name : $p->name;
                $s = mb_strtolower(trim($arName));
                $s = preg_replace('/[أإآ]/u', 'ا', $s);
                $s = preg_replace('/[ة]/u', 'ه', $s);
                $s = preg_replace('/[ى]/u', 'ي', $s);
                $s = preg_replace('/\s+/u', ' ', $s);

                return $s;
            } else {
                $enName = $p->translate('en') ? $p->translate('en')->name : $p->name;

                return strtolower(trim(preg_replace('/\s+/', ' ', $enName)));
            }
        });
        foreach ($groupedProducts as $products) {
            $productName = $products->first()->name;
            $washIron = $products->first(function ($p) {
                if (! $p->subCategory) {
                    return true;
                }
                $slug = strtolower($p->subCategory->slug);
                $name = strtolower($p->subCategory->name ?? '');

                return ($slug === 'carpet' || str_contains($slug, 'wash') || str_contains($name, 'غسيل') || str_contains($name, 'wash')) && ! str_contains($slug, 'dry') && ! str_contains($name, 'جاف');
            });
            $ironOnly = $products->first(function ($p) {
                if (! $p->subCategory) {
                    return false;
                }
                $slug = strtolower($p->subCategory->slug);
                $name = strtolower($p->subCategory->name ?? '');

                return (str_contains($slug, 'iron') || str_contains($name, 'كوي') || str_contains($name, 'كي')) && ! str_contains($slug, 'wash') && ! str_contains($name, 'غسيل');
            });
            $dryClean = $products->first(function ($p) {
                if (! $p->subCategory) {
                    return false;
                }
                $slug = strtolower($p->subCategory->slug);
                $name = strtolower($p->subCategory->name ?? '');

                return str_contains($slug, 'dry') || str_contains($name, 'جاف') || str_contains($name, 'dry');
            });

            if (! $washIron && ! $ironOnly && ! $dryClean) {
                $washIron = $products->first();
            }
            yield [$productName, $washIron, $ironOnly, $dryClean];
        }
    }
}
