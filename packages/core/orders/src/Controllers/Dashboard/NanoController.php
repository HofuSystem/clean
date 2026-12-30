<?php

namespace Core\Orders\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Orders\Models\Order;
use Core\Orders\Services\NanoCatalog;
use Core\Orders\Services\NanoWorkflow;
use Core\PaymentGateways\Models\PaymentTransaction;
use Core\Products\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NanoController extends Controller
{
    public const LABELS = [
        'pending_contact' => 'بانتظار التواصل', 'inspection_scheduled' => 'معاينة مجدولة',
        'awaiting_pricing' => 'بانتظار التسعير', 'awaiting_approval' => 'بانتظار اعتماد العميل',
        'confirmed' => 'مؤكد', 'in_the_way' => 'الفريق في الطريق', 'started' => 'جاري التنفيذ',
        'finished' => 'تم التنفيذ', 'canceled' => 'ملغي',
    ];

    public const SERVICES = ['furniture' => 'عزل الأثاث', 'carpet' => 'عزل السجاد', 'marble' => 'حماية الرخام', 'thermal' => 'التظليل الحراري'];

    public function __construct(private NanoCatalog $catalog) {}

    public function index(Request $request)
    {
        $query = Order::whereType('nano');
        $counts = (clone $query)->selectRaw('status, count(*) as amount')->groupBy('status')->pluck('amount', 'status');
        $orders = $query->with(['client', 'district', 'nanoDetail', 'nanoQuote'])
            ->when($request->filled('status'), fn ($q) => $q->whereStatus($request->string('status')->toString()))
            ->when($request->filled('reference'), fn ($q) => $q->whereReferenceId($request->string('reference')->trim()->toString()))
            ->latest('id')->paginate(20)->withQueryString();

        return view('orders::nano.index', compact('orders', 'counts') + ['title' => 'طلبات النانو']);
    }

    public function settings()
    {
        $config = $this->catalog->settings();
        $services = $this->catalog->services($config, true);
        $cities = DB::table('city_translations')->where('locale', 'ar')->pluck('name', 'city_id');

        return view('orders::nano.settings', compact('config', 'services', 'cities') + ['title' => 'إعدادات النانو']);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'cities' => 'required|array|min:1', 'cities.*' => 'integer|distinct|exists:cities,id',
            'methods' => 'required|array|min:1', 'methods.*' => 'in:card,wallet,points',
            'max_photos' => 'required|integer|min:1|max:10', 'banner' => 'nullable|url:http,https|max:255',
            'ar' => 'required|string|max:500', 'en' => 'required|string|max:500', 'enabled' => 'sometimes|boolean',
            'schedule' => 'required|array:furniture,carpet,marble,thermal', 'schedule.*.days' => 'required|array|min:1',
            'schedule.*.days.*' => 'integer|between:0,6', 'schedule.*.slots' => 'required|string|max:500',
        ]);
        DB::transaction(function () use ($data, $request) {
            $config = $this->catalog->settings(true);
            foreach ($config['services'] as $key => $service) {
                $schedule = $data['schedule'][$key] ?? abort(422);
                $slots = preg_split('/\s+/', trim($schedule['slots']));
                sort($slots);
                $end = '00:00';
                foreach ($slots as $slot) {
                    if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-3]):[0-5]\d$/D', $slot)
                        || substr($slot, 0, 5) < $end || substr($slot, 0, 5) >= substr($slot, 6)) {
                        throw ValidationException::withMessages(['schedule' => 'راجع صيغة الفترات وتأكد من عدم تداخلها']);
                    }
                    $end = substr($slot, 6);
                }
                $config['services'][$key] = ['id' => $service['id'], 'days' => array_map('intval', $schedule['days']), 'slots' => $slots];
            }
            unset($data['schedule']);
            $data['enabled'] = $request->boolean('enabled');
            $data['max_photos'] = (int) $data['max_photos'];
            $data['cities'] = array_map('intval', $data['cities']);
            DB::table('nano_settings')->where('id', 1)->update(['config' => json_encode($data + $config, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        });

        return back()->with('nano_saved', 'تم حفظ الإعدادات');
    }

    public function catalog(Request $request, string $service)
    {
        $config = $this->catalog->settings();
        $category = $config['services'][$service]['id'] ?? abort(404);
        $data = $request->validate([
            'kind' => 'required|in:category,product', 'product_id' => 'nullable|integer',
            'ar' => 'required|string|max:255', 'en' => 'required|string|max:255',
            'description_ar' => 'nullable|string|max:1000', 'description_en' => 'nullable|string|max:1000',
            'image' => 'nullable|url:http,https|max:255', 'status' => 'required|in:active,not-active',
            'price' => 'required_if:kind,product|nullable|numeric|decimal:0,2|min:0|max:999999',
            'city_prices' => 'sometimes|array', 'city_prices.*' => 'nullable|numeric|decimal:0,2|min:0.01|max:999999',
        ]);
        DB::transaction(function () use ($category, $data, $service, $config) {
            $product = $data['kind'] === 'product';
            $table = $product ? 'products' : 'categories';
            $values = ['image' => $data['image'] ?? '', 'status' => $data['status'], 'updated_at' => now()];
            $id = $category;
            if ($product) {
                if (in_array($service, ['carpet', 'furniture']) && $data['status'] === 'active' && (float) $data['price'] <= 0) {
                    throw ValidationException::withMessages(['price' => 'سعر الصنف مطلوب قبل التفعيل']);
                }
                $values['price'] = $data['price'];
                $id = $data['product_id'] ?? null;
            }
            if ($id === null) {
                $id = DB::table('products')->insertGetId($values + ['category_id' => $category, 'type' => 'nano',
                    'sku' => 'nano-'.Str::random(12), 'created_at' => now()]);
            } else {
                $query = DB::table($table)->where('id', $id)->where('type', 'nano')
                    ->when($product, fn ($q) => $q->where('category_id', $category));
                abort_unless($query->lockForUpdate()->first(), 404);
                $query->update($values);
            }
            if ($product && isset($data['city_prices'])) {
                $model = Product::whereType('nano')->findOrFail($id);
                foreach ($data['city_prices'] as $city => $price) {
                    abort_unless(in_array($city, $config['cities'], true), 422);
                    if ($price === null) {
                        $model->prices()->where('city_id', $city)->delete();
                    } else {
                        $model->prices()->updateOrCreate(['city_id' => $city], ['price' => $price, 'cost' => 0]);
                    }
                }
            }
            foreach (['ar', 'en'] as $locale) {
                DB::table($data['kind'].'_translations')->updateOrInsert([$data['kind'].'_id' => $id, 'locale' => $locale],
                    ['name' => $data[$locale], ($product ? 'desc' : 'intro') => $data['description_'.$locale] ?? null]);
            }
        });

        return back()->with('nano_saved', 'تم حفظ بيانات الكتالوج');
    }

    public function show(int $id)
    {
        $order = Order::whereType('nano')->with(['nanoDetail', 'nanoQuote', 'client', 'district'])->findOrFail($id);
        $service = $this->catalog->services($this->catalog->settings(), true, $order->city_id)[$order->nanoDetail->service];

        $attempt = PaymentTransaction::where('order_id', $order->id)
            ->where('for', 'nano_payment')->where('status', 'pending')->latest('id')->first();

        return view('orders::nano.show', compact('order', 'service', 'attempt') + ['title' => $order->reference_id]);
    }

    public function photo(int $id, int $index)
    {
        $order = Order::whereType('nano')->findOrFail($id);

        return Storage::disk('local')->response($order->nanoDetail->original['photos'][$index] ?? abort(404));
    }

    public function update(Request $request, int $id, NanoWorkflow $workflow)
    {
        $rules = ['status' => 'required|string', 'reason' => 'required_if:status,canceled|nullable|string|max:500',
            'inspection_at' => 'required_if:status,inspection_scheduled|nullable|date|after:now'];
        if ($request->input('status') === 'awaiting_approval') {
            $rules += NanoCatalog::itemRules(true) + [
                'execute_date' => 'required|date_format:Y-m-d|after_or_equal:today',
                'from' => 'required|date_format:H:i', 'to' => 'required|date_format:H:i|after:from',
                'note' => 'nullable|string|max:1000',
            ];
        }
        if ($request->input('status') === 'awaiting_approval' && is_array($request->items)) {
            $request->merge(['items' => array_values($request->items)]);
        }
        $data = $request->validate($rules);
        if ($data['status'] === 'awaiting_approval' &&
            now('Asia/Riyadh')->format('Y-m-d H:i') >= $data['execute_date'].' '.$data['from']) {
            throw ValidationException::withMessages(['execute_date' => 'اختر موعد تنفيذ في المستقبل']);
        }
        $workflow->change($id, $request->user()->id, $data);

        return back()->with('nano_saved', 'تم تحديث الطلب');
    }
}
