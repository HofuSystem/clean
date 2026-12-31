<?php

namespace Core\Orders\Controllers\Api\Client;

use App\Http\Controllers\Controller;
use Core\Categories\Models\Slider;
use Core\MediaCenter\Helpers\MediaCenterHelper;
use Core\Orders\DataResources\Api\Client\Order\NanoResource;
use Core\Orders\Models\Order;
use Core\Orders\Requests\Api\CreateOrderRequest;
use Core\Orders\Services\NanoCatalog;
use Core\Orders\Services\NanoCheckout;
use Core\Orders\Services\NanoWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NanoController extends Controller
{
    public function __construct(private NanoCatalog $catalog) {}

    public function home(Request $request): array
    {
        $config = $this->catalog->settings();
        $request->validate(['address_id' => 'nullable|integer']);
        $address = $request->filled('address_id') ? $request->user()->addresses()->findOrFail($request->address_id) : null;

        $city = $address?->city_id ?? $request->user()->city_id;
        $slides = $config['enabled'] ? Slider::with('currentSliderView')
            ->active()->where('type','nano')->where(fn ($q) => $q->whereNull('city_id')->orWhere('city_id',$city))
            ->latest()->orderByDesc('id')->get() : collect();
        $imageUrl = static fn ($image) => preg_match('~^https?://~i', $image ?? '') ? $image : MediaCenterHelper::getImageUrl($image);
        $slides = $slides->map(fn (Slider $slide) => [
            'id' => $slide->id, 'category_id' => $slide->category_id,
            'image' => $imageUrl($slide->image_ar), 'image_en' => $imageUrl($slide->image_en),
            'link' => $slide->currentSliderView ? route('slider.redirect', ['uuid'=>$slide->currentSliderView->uuid]) : null,
        ])->all();
        $first = $slides[0] ?? [];

        return ['status' => 'success', 'data' => [
            'sliders' => $slides,
            'enabled' => $config['enabled'], 'cities' => $config['cities'], 'banner' => (app()->getLocale()==='en' ? ($first['image_en'] ?? null) : null) ?? ($first['image'] ?? null),
            'covered' => $address ? in_array($address->city_id, $config['cities']) : null,
            'max_photos' => $config['max_photos'], 'contact_message' => $config[app()->getLocale() === 'ar' ? 'ar' : 'en'],
            'services' => $config['enabled'] ? array_values($this->catalog->services($config, false, $address?->city_id ?? $request->user()->city_id)) : [],
        ]];
    }

    public function slots(Request $request): array
    {
        $input = $request->validate(['service' => 'required|string', 'address_id' => 'required|integer']);
        $address = $request->user()->addresses()->findOrFail($input['address_id']);
        $config = $this->catalog->settings();
        abort_unless($config['enabled'] && in_array($address->city_id, $config['cities']), 422, 'outside_service_area');
        abort_unless(isset($this->catalog->services($config)[$input['service']]), 404);

        return ['status' => 'success', 'data' => $this->catalog->slots($config, $input['service'], $address->city_id)];
    }

    public function store(Request $request, NanoWorkflow $workflow)
    {
        $request->merge(['request_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate(NanoCatalog::itemRules(false) + [
            'request_key' => 'required|uuid', 'address_id' => 'required|integer', 'slot' => 'required|string|max:32',
            'service' => 'required|in:furniture,carpet,marble,thermal', 'facades' => 'required_if:service,thermal|nullable|integer|min:1|max:999',
            'phone_share_consent' => 'accepted', 'note' => 'nullable|string|max:1000', 'attachments' => 'sometimes|array|max:10',
            'attachments.*' => 'file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $rules = array_filter((new CreateOrderRequest)->rules(), fn ($key) => str_starts_with($key, 'analytics_context'), ARRAY_FILTER_USE_KEY);
        $analytics = validator($request->only('analytics_context'), $rules);
        if ($analytics->passes()) {
            $data += $analytics->validated();
        }
        $order = $workflow->submit($request->user(), $data, $request->file('attachments', []));

        return (new NanoResource($order))->additional(['status' => 'success', 'message' => '']);
    }

    public function preview(Request $request, int $id, NanoCheckout $checkout): array
    {
        return $this->checkout($request, $id, $checkout, true);
    }

    public function approve(Request $request, int $id, NanoCheckout $checkout): array
    {
        return $this->checkout($request, $id, $checkout, false);
    }

    private function checkout(Request $request, int $id, NanoCheckout $checkout, bool $preview): array
    {
        $data = $request->validate([
            'quote_id' => 'required|integer', 'method' => 'required|in:card,wallet,points',
            'coupon_code' => 'nullable|string|max:100', 'points_amount' => 'nullable|integer|min:1',
            'wallet_amount' => 'nullable|numeric|decimal:0,2|min:0|max:99999999',
            'expected_card_amount' => 'nullable|numeric|decimal:0,2|min:0|max:99999999',
            'expected_total' => ($preview ? 'nullable' : 'required').'|numeric|decimal:0,2|min:0',
        ]);

        return ['status' => 'success', 'data' => $checkout->approve($request->user(), $id, $data, $preview)];
    }

    public function photo(Request $request, int $id, int $index)
    {
        $order = Order::whereType('nano')->whereClientId($request->user()->id)->findOrFail($id);

        return Storage::disk('local')->response($order->nanoDetail->original['photos'][$index] ?? abort(404));
    }
}
