<?php

namespace Core\Orders\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Orders\Services\NanoCatalog;
use Core\Products\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NanoCatalogController extends Controller
{
    public function __construct(private NanoCatalog $catalog) {}

    public function index(Request $request)
    {
        $product=$request->routeIs('dashboard.products.*');
        $services=$this->catalog->services($this->catalog->settings(),true);
        $title=$product?'منتجات النانو':'أقسام النانو';
        return view('orders::nano.catalog.index',compact('product','services','title'));
    }

    public function edit(Request $request,?int $id=null)
    {
        $product=$request->routeIs('dashboard.products.*');
        $config=$this->catalog->settings();
        $services=$this->catalog->services($config,true);
        $cities=DB::table('city_translations')->where('locale','ar')->whereIn('city_id',$config['cities'])->pluck('name','city_id');
        $selected=$request->query('service',array_key_first($services));
        $item=[];
        if ($id!==null) {
            foreach ($services as $key=>$service) {
                $candidate=$product?collect($service['products'])->firstWhere('id',$id):$service;
                if (($candidate['id']??null)===$id) {
                    $selected=$key;
                    $item=$candidate;
                    break;
                }
            }
            abort_if(!$item,404);
        }
        $title=$product?($id?'تعديل منتج النانو':'إضافة منتج النانو'):'تعديل قسم النانو';
        return view('orders::nano.catalog.edit',compact('product','services','title','item','selected','cities'));
    }

    public function save(Request $request,?int $id=null)
    {
        $product=$request->routeIs('dashboard.products.*');
        $service=$request->validate(['service'=>'required|string'])['service'];
        $config = $this->catalog->settings();
        $category = $config['services'][$service]['id'] ?? abort(404);
        $data = $request->validate([
            'photo'=>'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'ar' => 'required|string|max:255', 'en' => 'required|string|max:255',
            'description_ar' => 'nullable|string|max:1000', 'description_en' => 'nullable|string|max:1000',
            'image' => 'nullable|url:http,https|max:255', 'status' => 'required|in:active,not-active',
            'price' => [$product?'required':'nullable','numeric','decimal:0,2','min:0','max:999999'],
            'city_prices' => 'sometimes|array', 'city_prices.*' => 'nullable|numeric|decimal:0,2|min:0.01|max:999999',
        ]);
        abort_if(!$product && $id!==$category,404);
        DB::transaction(function () use ($category, $data, $service, $config,$product,$id) {
            $table = $product ? 'products' : 'categories';
            $values = ['image' => $data['image'] ?? '', 'status' => $data['status'], 'updated_at' => now()];
            if (isset($data['photo'])) {
                $values['image']=Storage::disk('public')->url($data['photo']->store('nano','public'));
            }
            if ($product) {
                if (in_array($service, ['carpet', 'furniture']) && $data['status'] === 'active' && (float) $data['price'] <= 0) {
                    throw ValidationException::withMessages(['price' => 'سعر الصنف مطلوب قبل التفعيل']);
                }
                $values['price'] = $data['price'];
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
                DB::table(($product?'product':'category').'_translations')->updateOrInsert([($product?'product':'category').'_id' => $id, 'locale' => $locale],
                    ['name' => $data[$locale], ($product ? 'desc' : 'intro') => $data['description_'.$locale] ?? null]);
            }
        });

        return redirect()->route($product?'dashboard.products.nano':'dashboard.categories.nano')->with('nano_saved','تم الحفظ بنجاح');
    }

}
