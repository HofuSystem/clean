<?php

namespace Core\Orders\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Orders\Models\Order;
use Core\Orders\Services\NanoCatalog;
use Core\Orders\Services\NanoWorkflow;
use Core\PaymentGateways\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

        $types = Order::whereNotNull('type')->where('type','!=','nano')->distinct()->pluck('type');
        return view('orders::nano.index', compact('orders', 'counts', 'types') + ['title' => 'طلبات النانو']);
    }

    public function settings()
    {
        return redirect()->route('dashboard.settings.settings');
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
