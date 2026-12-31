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
        return redirect()->route('dashboard.orders.index', ['type'=>'nano','nano_overview'=>1] + $request->only('status','trash'));
    }

    public function overview(Request $request)
    {
        $filters = $request->validate([
            'status'=>['nullable',\Illuminate\Validation\Rule::in(array_keys(self::LABELS))],
            'order'=>'nullable|integer|min:1','trash'=>'nullable|boolean','month'=>'nullable|boolean',
        ]);
        $base = Order::whereType('nano');
        $counts = (clone $base)->selectRaw('status, count(*) as amount')->groupBy('status')->pluck('amount','status');
        $finishedThisMonth = (clone $base)->whereStatus('finished')
            ->where('order_status_times->finished', '>=', now('Asia/Riyadh')->startOfMonth()->toDateTimeString())->count();

        if ($request->boolean('trash')) {
            $base->onlyTrashed();
        }
        $orders = $base->with(['nanoDetail', 'nanoQuote', 'client', 'district'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->whereStatus($status))
            ->when(($filters['status'] ?? null) === 'finished' && $request->boolean('month'),
                fn ($query) => $query->where('order_status_times->finished','>=',now('Asia/Riyadh')->startOfMonth()->toDateTimeString()))
            ->latest('orders.id')->paginate(20)
            ->appends($request->except('order'));
        $selected = isset($filters['order']) ? $orders->getCollection()->firstWhere('id', (int) $filters['order']) : $orders->first();
        $viewer = $request->user();
        $canView = $viewer && ($viewer->hasAnyRole(['super_admin','admin','it']) || $viewer->can('dashboard.nano.show'));
        $canUpdate = $viewer && ($viewer->hasAnyRole(['super_admin','admin','it']) || $viewer->can('dashboard.nano.update'));
        $detail = $selected && !$selected->trashed() && $canView ? $this->presentation($selected) : null;

        return view('orders::nano.overview', compact('counts','finishedThisMonth','orders','selected','detail','canView','canUpdate')
            + ['title'=>'طلبات النانو']);
    }

    public function settings()
    {
        return redirect()->route('dashboard.settings.settings');
    }

    public function show(int $id)
    {
        $order = Order::whereType('nano')->with(['nanoDetail', 'nanoQuote', 'client', 'district'])->findOrFail($id);
        return view('orders::nano.show', $this->presentation($order) + ['title'=>$order->reference_id]);
    }

    private function presentation(Order $order): array
    {
        $service = $this->catalog->services($this->catalog->settings(), true, $order->city_id)[$order->nanoDetail->service];
        $attempt = PaymentTransaction::where('order_id',$order->id)
            ->where('for','nano_payment')->where('status','pending')->latest('id')->first();

        return compact('order','service','attempt');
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
