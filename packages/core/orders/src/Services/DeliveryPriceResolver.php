<?php

namespace Core\Orders\Services;

use Core\Categories\Models\Category;
use Core\Orders\Models\DeliveryPrice;
use Core\Orders\Models\Order;
use Core\Orders\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;

class DeliveryPriceResolver
{
    /** Match the existing category/area rules and select the highest delivery price. */
    public function find(mixed $categoryId, mixed $cityId, mixed $districtId): ?DeliveryPrice
    {
        $query = DeliveryPrice::query();
        foreach (['category_id' => $categoryId, 'city_id' => $cityId, 'district_id' => $districtId] as $column => $identifier) {
            $query->where(function (Builder $scope) use ($column, $identifier): void {
                $scope->whereNull($column);
                if (is_int($identifier) || (is_string($identifier) && ctype_digit($identifier))) {
                    $scope->orWhere($column, $identifier);
                } elseif (is_array($identifier)) {
                    $scope->orWhereIn($column, $identifier);
                }
            });
        }

        return $query->orderBy('price', 'desc')->first();
    }

    public function findForOrder(Order $order): ?DeliveryPrice
    {
        if ($order->type === 'sales') {
            $categoryIds = Category::query()->where('slug', 'gifts-and-flowers')->value('id');
        } else {
            $order->items->loadMissing('product');
            $categoryIds = $order->items->flatMap(function (OrderItem $item): array {
                $productData = is_array($item->product_data)
                    ? $item->product_data
                    : json_decode((string) $item->product_data, true);

                return [
                    $productData['category_id'] ?? $item->product?->category_id,
                    $productData['sub_category_id'] ?? $item->product?->sub_category_id,
                ];
            })->filter()->unique()->all();
        }

        return $this->find($categoryIds, $order->city_id, $order->district_id);
    }

    /** Use the area's threshold when set, otherwise the configured global threshold. */
    public function charge(?DeliveryPrice $rule, mixed $subtotal, mixed $globalThreshold, mixed $globalCharge): mixed
    {
        $threshold = $rule?->free_delivery ?? $globalThreshold;
        $charge = $rule?->price ?? $globalCharge;
        if (is_numeric($subtotal) && is_numeric($threshold) && (float) $threshold >= 0 && (float) $subtotal >= (float) $threshold) {
            return 0;
        }

        return $charge;
    }
}
