<?php

namespace App\Support;

use Core\Categories\Models\Category;
use Illuminate\Support\Collection;

class WebsitePrices
{
    public static function carpetRate(mixed $value): ?float
    {
        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }

    public static function isAreaCarpet(string $slug, string $item): bool
    {
        return $slug === 'carpets-furnishings'
            && in_array(mb_strtolower(trim(str_replace('ـ', '', $item))), ['سجاد', 'السجاد', 'carpet', 'carpets'], true);
    }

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

    public static function carePrices(string $slug, bool $arabic): array
    {
        $abaya = $slug === 'abayas';
        if (! $abaya && $slug !== 'bedding-blankets') {
            return [];
        }

        $prices = [];
        $pattern = $abaya ? '/\b(?:(?:ال)?عبا[يء]ة|abaya)\b/iu' : '/\b(?:(?:ال)?بطانية|blanket)\b/iu';
        foreach (self::categories($abaya ? 'womens-laundry' : 'carpets-furnishings') as $category) {
            foreach (self::rows($category, $arabic) as [$item, $wash, $iron, $dry]) {
                $name = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $item);
                if (! preg_match($pattern, $name) || preg_match('/غطاء|\bcover\b/iu', $name)) {
                    continue;
                }
                $amounts = array_filter([
                    ($arabic ? 'غسيل وكي' : 'Wash & Iron') => $wash?->price,
                    ($arabic ? 'كي فقط' : 'Iron Only') => $abaya ? $iron?->price : null,
                    ($arabic ? 'غسيل جاف' : 'Dry Clean') => $dry?->price,
                ], fn ($price) => $price !== null);
                if ($amounts) {
                    $prices[$item] = $amounts;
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
