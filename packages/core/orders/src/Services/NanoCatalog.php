<?php

namespace Core\Orders\Services;

use Core\Categories\Models\Category;
use Core\Products\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NanoCatalog
{
    public const GENERAL_FIELDS = ['nano_tab','nano_cities','nano_allowed_payment_methods','nano_max_photos','nano_banner','nano_contact_ar','nano_contact_en'];

    public static function generalRules(): array
    {
        return [
            'nano_tab'=>'sometimes|required|boolean',
            'nano_cities'=>'required_if:nano_tab,1|nullable|array',
            'nano_cities.*'=>'integer|distinct|exists:cities,id',
            'nano_allowed_payment_methods'=>'required_with:nano_tab|array|min:1',
            'nano_allowed_payment_methods.*'=>'distinct|in:card,wallet,points',
            'nano_max_photos'=>'required_with:nano_tab|integer|min:1|max:10',
            'nano_banner'=>'nullable|url:http,https|max:255',
            'nano_contact_ar'=>'required_with:nano_tab|string|max:500',
            'nano_contact_en'=>'required_with:nano_tab|string|max:500',
        ];
    }

    public function saveGeneralSettings(array $data): void
    {
        $this->patchSettings(fn ($config)=> [
            'enabled'=>(bool)$data['nano_tab'], 'cities'=>array_map('intval',$data['nano_cities']??[]),
            'methods'=>array_values($data['nano_allowed_payment_methods']), 'max_photos'=>(int)$data['nano_max_photos'],
            'banner'=>$data['nano_banner']??null,'ar'=>$data['nano_contact_ar'],'en'=>$data['nano_contact_en'],
        ] + $config);
    }

    public function patchSettings(callable $patch): void
    {
        DB::transaction(function () use ($patch) {
            $config = $patch($this->settings(true));
            DB::table('nano_settings')->where('id',1)->update(['config'=>json_encode($config,JSON_THROW_ON_ERROR),'updated_at'=>now()]);
        });
    }

    public function settings(bool $lock = false): array
    {
        $row = DB::table('nano_settings')->where('id', 1)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($row, 503, 'Run NanoSeeder first');

        return json_decode($row->config, true, 512, JSON_THROW_ON_ERROR);
    }

    public function services(array $config, bool $admin = false, ?int $city = null): array
    {
        $services = [];
        $categories = Category::with('translations')->whereType('nano')->get()->keyBy('id');
        $products = Product::with(['translations', 'prices'])->whereType('nano')->get()->groupBy('category_id');
        foreach ($config['services'] as $key => $service) {
            $category = $categories->get($service['id']);
            if (! $category || (! $admin && $category->status !== 'active')) {
                continue;
            }
            $data = $this->describe($category, 'intro') + ['service' => $key, 'products' => []];
            foreach ($products->get($category->id, []) as $item) {
                if (! $admin && $item->status !== 'active') {
                    continue;
                }
                $price = (float) ($item->prices->firstWhere('city_id', $city)?->price ?? $item->getRawOriginal('price'));
                $data['products'][] = $this->describe($item, 'desc') + [
                    ...($admin ? ['city_prices' => $item->prices->pluck('price', 'city_id')->all()] : []),
                    'price' => $price ?: null,
                    'price_type' => ! $price ? 'inspection' : (in_array($key, ['marble', 'thermal']) ? 'indicative' : 'estimated'),
                    'unit' => $key === 'furniture' ? 'piece' : 'm2',
                ];
            }
            $services[$key] = $data;
        }

        return $services;
    }

    private function describe($record, string $description): array
    {
        $data = ['id' => $record->id, 'image' => $record->getRawOriginal('image'), 'status' => $record->status];
        foreach (['ar', 'en'] as $locale) {
            $translation = $record->translations->firstWhere('locale', $locale);
            $data[$locale] = $translation?->name;
            $data['description_'.$locale] = $translation?->{$description};
        }

        return $data;
    }

    public function slots(array $config, string $service): array
    {
        $schedule = $config['services'][$service] ?? abort(404);
        $slots = [];
        for ($i = 0; $i < 14; $i++) {
            $date = now('Asia/Riyadh')->startOfDay()->addDays($i);
            if (in_array($date->dayOfWeek, $schedule['days'])) {
                foreach ($schedule['slots'] as $range) {
                    [$from,$to] = explode('-', $range);
                    if ($date->copy()->setTimeFromTimeString($from)->isFuture()) {
                        $slots[] = $date->toDateString().' '.$from.'-'.$to;
                    }
                }
            }
        }

        return $slots;
    }

    /** Estimates use catalog prices. Only authenticated staff may supply final unit prices. */
    public function lines(array $service, array $items, bool $final = false): array
    {
        $products = collect($service['products'])->keyBy('id');
        $key = $service['service'];
        $lines = [];
        foreach ($items as $item) {
            $product = $products->get($item['product_id']);
            if (! $product || $product['status'] !== 'active') {
                throw ValidationException::withMessages(['items' => 'Invalid Nano product']);
            }
            $price = $final ? round($item['unit_price'], 2) : $product['price'];
            $qty = $key === 'furniture' ? (int) ($item['quantity'] ?? 0) : 1;
            $width = $height = $area = null;
            if ($key === 'carpet') {
                $width = (float) ($item['width'] ?? 0);
                $height = (float) ($item['height'] ?? 0);
                $area = $width * $height;
            } elseif ($final && $key !== 'furniture') {
                $area = (float) ($item['area'] ?? 0);
            }
            if (! $qty || $area === 0.0 || ((! $price) && ($final || in_array($key, ['carpet', 'furniture'])))) {
                throw ValidationException::withMessages(['items' => 'Check quantity, measurements and price']);
            }
            $total = ! $final && in_array($key, ['marble', 'thermal']) ? null : round($price * $qty * ($area ?? 1), 2);
            if ($total !== null && ($total <= 0 || $total > 99999999)) {
                throw ValidationException::withMessages(['items' => 'Invalid line total']);
            }
            $lines[] = ['product_id' => $product['id'], 'ar' => $product['ar'], 'en' => $product['en'],
                'quantity' => $qty, 'width' => $width, 'height' => $height, 'area' => $area, 'unit_price' => $price, 'total' => $total];
        }

        return $lines;
    }

    public static function itemRules(bool $final): array
    {
        $rules = [
            'items' => 'required|array|list|min:1|max:80',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|integer|min:1|max:999',
            'items.*.width' => 'nullable|numeric|decimal:0,2|min:0.01|max:999',
            'items.*.height' => 'nullable|numeric|decimal:0,2|min:0.01|max:999',
        ];

        return $final ? $rules + [
            'items.*.area' => 'nullable|numeric|decimal:0,2|min:0.01|max:99999',
            'items.*.unit_price' => 'required|numeric|decimal:0,2|min:0.01|max:999999',
        ] : $rules;
    }
}
