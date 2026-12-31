<?php

namespace Core\Products\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Settings\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

use Core\Comments\Requests\CommentRequest;
use Core\Comments\DataResources\CommentResource;
use Core\Products\Requests\ProductsRequest;
use Core\Products\Requests\ImportProductsRequest;
use Core\Products\Exports\ProductsExport;
use Core\Products\Services\ProductsService;
use Core\Categories\Services\CategoriesService;
use Core\Info\Services\CitiesService;
use Core\Products\Models\Product;
use Core\Products\Requests\CreateProductsRequest;

class ProductsController extends Controller
{
    use ApiResponse;
    public function __construct(protected ProductsService $productsService,protected CategoriesService $categoriesService,protected CitiesService $citiesService){}

    public function index(Request $request){
        $isSales = $request->routeIs('dashboard.products.sales') || $request->query('type') === 'sales';
        if ($isSales) {
            $filters = $request->input('filters', []);
            $filters['type'] = 'sales';
            $request->merge(['filters' => $filters]);
        }
        $title      = ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? 'منتجات النانو' : ($isSales ? trans('Sales Product index') : trans('Product index'));
        if ($request->query('type') === 'clothes' && !$isSales && !$request->routeIs('dashboard.products.nano')) {
            $title = 'منتجات الغسيل';
        }
        $screen     = 'products-index';
        $total      = $this->productsService->totalCount(($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? 'nano' : ($isSales ? 'sales' : ($request->query('type') === 'clothes' ? 'clothes' : 'non-sales')));
        $trash      = $this->productsService->trashCount(($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? 'nano' : ($isSales ? 'sales' : ($request->query('type') === 'clothes' ? 'clothes' : 'non-sales')));
		$cities = $this->citiesService->selectable('id','name');
		$categories     = $this->categoriesService->selectable('id','name',[['parent_id',null]],!($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano'), ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? ['nano'] : ($isSales ? ['sales'] : ($request->query('type') === 'clothes' ? ['clothes'] : ['clothes','services'])));
		$subCategories  = $this->categoriesService->selectable('id','name',[['parent_id','!=',null]],!($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano'), ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? ['nano'] : ($isSales ? ['sales'] : ($request->query('type') === 'clothes' ? ['clothes'] : ['clothes','services'])));

        return view('products::pages.products.list', compact('title','screen','categories','subCategories','cities',"total","trash", "isSales"));
    }
    public function create(Request $request){
        $isSales = $request->routeIs('dashboard.products.sales.create') || $request->input('type') === 'sales';
        $item           =  null;
        $screen         = 'Product-create';
		$title          = ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? 'منتجات النانو' : ($isSales ? trans("Sales Product create") : trans("Product  create"));
		$categories     = $this->categoriesService->selectable('id','name',[['parent_id',null]], !($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano'), ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? ['nano'] : ($isSales ? ['sales'] : ['clothes','services']));
		$subCategories  = $this->categoriesService->selectable('id','name',[['parent_id','!=',null]], !($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano'), ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? ['nano'] : ($isSales ? ['sales'] : ['clothes','services']));
		$cities = $this->citiesService->selectable('id','name');
        return view('products::pages.products.create', compact('item','title','screen','cities','categories','subCategories','isSales') );
    }
    public function store(CreateProductsRequest $request){
        try {
            DB::beginTransaction();
            $data = $request->except('additional_products');
            $isWashingBatch = $request->type === 'clothes' && !$request->boolean('is_package');

            if ($isWashingBatch) {
                foreach ($request->input('additional_products', []) as $washingProduct) {
                    $productData = array_merge($data, $washingProduct, [
                        'prices' => [],
                        'prices_present' => 0,
                        'variants' => [],
                        'variants_present' => 0,
                    ]);
                    $record = $this->productsService->storeOrUpdate($productData);
                }
            } else {
                $record = $this->productsService->storeOrUpdate($data);
            }
            $record->deleteUrl  = route('dashboard.products.delete',$record->id);
            $record->updateUrl  = route('dashboard.products.edit',['id'=>$record->id,'type'=>$record->type]);
            DB::commit();
            \Core\Categories\Services\CategoryCacheService::flush();
            return $this->returnData(trans('Products were  saved'),['entity'=>$record->itemData]);
        }catch(ValidationException $e){
            DB::rollback();
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            DB::rollback();
            return $this->returnErrorMessage(trans('system Error please try again later'). ': ' . $e->getMessage(),[],[],422);
        }

    }

    public function createOrEdit(Request $request,$id = null){
        $item = isset($id) ? $this->productsService->get($id) : null;
        if ($item && $request->query('type') !== $item->type) {
            return redirect()->route('dashboard.products.edit',
                ['id'=>$item->id,'type'=>$item->type] + $request->query());
        }
        $screen     = isset($item)  ? 'Product-edit'          : 'Product-create';
        $title      = isset($item)  ? trans("Product  edit")  : trans("Product  create");
		$categories = $this->categoriesService->selectable('id','name',[['parent_id',null]],false,($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? ['nano'] : []);
		$subCategories = $this->categoriesService->selectable('id','name',[['parent_id','!=',null]]);
		$cities = $this->citiesService->selectable('id','name');

        $globalSettings = \Core\Products\Models\ProductSetting::whereNull('parent_id')
            ->active()
            ->with(['translations', 'productSettings' => function($q) {
                $q->active()->with('translations');
            }])
            ->get();

        if ($item) {
            $item->load([
                'productSettings' => function ($q) {
                    $q->active()->with(['translations', 'parent']);
                },
                'variants',
            ]);
        }

        $isSales = $item?->type === 'sales';
        return view('products::pages.products.edit', compact('item','title','screen','categories','subCategories','cities','globalSettings','isSales') );
    }

    public function storeOrUpdate(ProductsRequest $request, $id = null){
        if ($id && ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano')) {
            abort_unless(\Core\Products\Models\Product::whereType('nano')->whereKey($id)->exists(),404);
        }
        try {
            DB::beginTransaction();
            $record             = $this->productsService->storeOrUpdate($request->all(),$id);
            $record->deleteUrl  = route('dashboard.products.delete',$record->id);
            $record->updateUrl  = route('dashboard.products.edit',['id'=>$record->id,'type'=>$record->type]);
            DB::commit();
            \Core\Categories\Services\CategoryCacheService::flush();
            return $this->returnData(trans('Product saved'),['entity'=>$record->itemData]);
        }catch(ValidationException $e){
            DB::rollback();
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'),[],[],422);
        }
    }


    public function show(Request $request, $id){
        $title = trans('Product index');
        $screen     = 'products-index';
        $item       = $this->productsService->get($id);
        if ($request->query('type') !== $item->type) {
            return redirect()->route('dashboard.products.show',
                ['id'=>$item->id,'type'=>$item->type] + $request->query());
        }
        $comments   = $item->comments()->where('parent_id',null)->get();
        return view('products::pages.products.show', compact('title','screen','item','comments'));
    }


    public function delete(Request $request,$id){
        try {
            DB::beginTransaction();
            $record             = $this->productsService->delete($id,$request->final);
            DB::commit();
            \Core\Categories\Services\CategoryCacheService::flush();
            return $this->returnSuccessMessage(trans('Product deleted'));
        }catch(ValidationException $e){
            DB::rollback();
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'),[],[],422);
        }
    }

    public function dataTable(Request $request){
        try {
            $isSales = $request->routeIs('dashboard.products.sales') || $request->query('type') === 'sales';
            if ($isSales) {
                $filters = $request->input('filters', []);
                if (is_string($filters)) {
                    $filters = json_decode($filters, true) ?? [];
                }
                $filters['type'] = 'sales';
                $request->merge(['filters' => $filters]);
            }
            $filterType = null;
            if ($request->routeIs('dashboard.products.nano') || $request->query('type') === 'nano' || $request->page !== 'best_sales') {
                $filterType = ($request->routeIs('dashboard.products.nano*') || $request->query('type') === 'nano') ? 'nano' : ($isSales ? 'sales' : ($request->query('type') === 'clothes' ? 'clothes' : 'non-sales'));
            }
            $data             = $this->productsService->dataTable($request->draw, $filterType);
            return $this->returnData(trans('data founded'),$data);
        }catch(ValidationException $e){
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'),[],[],422);
        }
    }
    public function importView(Request $request){
        $title      = trans('Product import');
        $screen     = 'Product-import';
        $url        = route('dashboard.products.import') ;
        $exportUrl  = route('dashboard.products.export',['headersOnly' => 1]) ;
        $backUrl    = route('dashboard.products.index') ;
        $cols       = ['translations.en.name'=>'name en','translations.ar.name'=>'name ar','translations.en.desc'=>'desc en','translations.ar.desc'=>'desc ar','image'=>'image','type'=>'type','sku'=>'sku','is_package'=>'is package','category_id'=>'category','sub_category_id'=>'sub category','price'=>'price','quantity'=>'quantity','status'=>'status'];
        return view('settings::views.import', compact('title','screen','url','exportUrl','backUrl','cols'));
    }
    public function import(ImportProductsRequest $request){
        try {
            DB::beginTransaction();
            $this->productsService->import($request->data);
            DB::commit();
            return $this->returnSuccessMessage(trans('Product saved'));
        }catch(ValidationException $e){
            DB::rollback();
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'),[],[],422);
        }
    }
    public function export(Request $request)
    {
        $filename = $request->headersOnly ? 'products-template.xlsx' : 'products.xlsx';
        return Excel::download(new ProductsExport($request->headersOnly,$request->cols), $filename);
    }
    public function comment(CommentRequest $request,$id){
        try {
            DB::beginTransaction();
            $comment = $this->productsService->comment($id,$request->content,$request->parent_id);
            DB::commit();
            return $this->returnData(trans('comment created'),['comment'=>new CommentResource($comment)]);
        }catch(ValidationException $e){
            DB::rollback();
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'),[],[],422);
        }
    }
    public function restore(Request $request,$id){
        try {
            DB::beginTransaction();
            $record             = $this->productsService->restore($id);
            DB::commit();
            return $this->returnSuccessMessage(trans('Product restored'));
        }catch(ValidationException $e){
            DB::rollback();
            return $this->returnErrorMessage($e->getMessage(),$e->errors(),[],422);
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'),[],[],422);
        }
    }
    public function bestSales(Request $request){
        $screen     = 'best-sale-products-index';
        $title      = trans('best sales products');

        return view('products::pages.products.best_sales', compact('title','screen') );
    }
    public function salesExport(Request $request)
    {
        $filename = $request->headersOnly ? 'best-sale-products-template.xlsx' : 'best-sale-products.xlsx';
        return Excel::download(new ProductsExport($request->headersOnly,$request->cols), $filename);
    }

    public function associateSettings(Request $request, $id)
    {
        $request->validate([
            'setting_id' => 'required|exists:product_settings,id',
            'option_ids' => 'nullable|array',
            'option_ids.*' => 'exists:product_settings,id',
        ]);

        try {
            DB::beginTransaction();

            $product = $this->productsService->get($id);
            $parentSettingId = $request->setting_id;
            $optionIds = $request->input('option_ids', []);

            // All IDs to associate for this setting (parent + options)
            $allIdsToAssociate = array_merge([$parentSettingId], $optionIds);

            // Get all possible option IDs for this parent setting
            $allPossibleOptionIds = \Core\Products\Models\ProductSetting::where('parent_id', $parentSettingId)
                ->pluck('id')
                ->toArray();

            // All possible setting/option IDs for this parent hierarchy
            $allHierarchyIds = array_merge([$parentSettingId], $allPossibleOptionIds);

            // Detach any settings/options from this hierarchy that are not currently chosen
            $product->productSettings()->detach(array_diff($allHierarchyIds, $allIdsToAssociate));

            // Sync/attach the chosen setting and options without detaching other hierarchies
            $product->productSettings()->syncWithoutDetaching($allIdsToAssociate);

            DB::commit();
            return $this->returnSuccessMessage(trans('Product settings saved successfully'));
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'), [], [], 422);
        }
    }

    public function deleteSetting(Request $request, $id, $settingId)
    {
        try {
            DB::beginTransaction();

            $product = $this->productsService->get($id);

            // Get all option IDs for this parent setting
            $allOptionIds = \Core\Products\Models\ProductSetting::where('parent_id', $settingId)
                ->pluck('id')
                ->toArray();

            // All IDs to detach (parent + options)
            $allIdsToDetach = array_merge([$settingId], $allOptionIds);

            $product->productSettings()->detach($allIdsToDetach);

            DB::commit();
            return $this->returnSuccessMessage(trans('Product setting removed successfully'));
        } catch (\Throwable $e) {
            DB::rollback();
            report($e);
            return $this->returnErrorMessage(trans('system Error please try again later'), [], [], 422);
        }
    }
}
