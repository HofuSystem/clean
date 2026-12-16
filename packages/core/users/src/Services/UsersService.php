<?php

namespace Core\Users\Services;

use Core\Comments\Services\CommentingService;
use Core\Users\Models\User;
use Core\Users\DataResources\UsersResource;
use Core\Orders\Services\OrdersService;
use Core\Wallet\Services\WalletTransactionsService;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class UsersService
{
    public function __construct(protected CommentingService $commentingService,protected RolesService $rolesService,protected OrdersService $ordersService,protected WalletTransactionsService $walletTransactionsService,protected PointsService $pointsService,protected AddressesService $addressesService){}

    public function selectable(string $key,string $value,array $selected =[],$role = null,$with = []){
        $selected[] = 'id';
        if(!in_array($key,[])){
            $selected[] = $key;
        }
        if(!in_array($value,[])){
            $selected[] = $value;
        }
        return User::select($selected)
        ->with($with)
        ->underMyControl()
        ->when(isset($role),function($roleQuery) use ($role){
            $roleQuery->whereHas('roles',function($roleQuery) use ($role){
                $roleQuery->when(is_array($role),function($roleQuery)use($role){
                    $roleQuery->whereIn('name',$role);
                })->when(is_string($role),function($roleQuery)use($role){
                    $roleQuery->where('name',$role);
                });
            });
        })->get();
    }

    public function storeOrUpdate(array $data = [],$id = null){
        $recordData = array_filter($data,fn($key) => in_array($key, ['image','fullname','email','email_verified_at','phone','phone_verified_at','is_active','is_allow_notify','date_of_birth','identity_number','wallet','points_balance','gender','rate_avg','referral_code','verified_code','last_login_at','translations']),ARRAY_FILTER_USE_KEY);
        $record     = User::updateOrCreate(['id' => $id],$recordData);
        $roles      = Role::whereIn('id', $data['roles'] ?? [])->get();
        $record->syncRoles($roles);
        $technicals = $data['technicals'] ?? [];
        User::where('operator_id',$record->id)->update(['operator_id' => null]);
        if(isset($technicals) && count($technicals) > 0){
            User::whereIn('id',$technicals)->update(['operator_id' => $record->id]);
        }

        
        if(!isset($id)){
            //saving on create the related ordersItems
            $ordersItems            = $data['orders'] ?? [];
            foreach ($ordersItems as $index => $itemValues) {
                $itemValues['client_id'] = $record->id;
                $this->ordersService->storeOrUpdate($itemValues,$itemValues['id'] ?? null);
            }
            //saving on create the related walletTransactionsItems
            $walletTransactionsItems            = $data['walletTransactions'] ?? [];
            foreach ($walletTransactionsItems as $index => $itemValues) {
                $itemValues['user_id'] = $record->id;
                $this->walletTransactionsService->storeOrUpdate($itemValues,$itemValues['id'] ?? null);
            }
            //saving on create the related pointsItems
            $pointsItems            = $data['points'] ?? [];
            foreach ($pointsItems as $index => $itemValues) {
                $itemValues['user_id'] = $record->id;
                $this->pointsService->storeOrUpdate($itemValues,$itemValues['id'] ?? null);
            }
            //saving on create the related addressesItems
            $addressesItems            = $data['addresses'] ?? [];
            foreach ($addressesItems as $index => $itemValues) {
                $itemValues['user_id'] = $record->id;
                $this->addressesService->storeOrUpdate($itemValues,$itemValues['id'] ?? null);
            }
        }
           
        return $record;
    }
    public function updatePassword($id,$password){
        $user = $this->get($id);
        $user->update(['password' => $password]);
        // Delete all tokens (for API authentication)
        $user->tokens()->delete();

        return $user;
    }

    public function get(int $id){
        return  User::findOrFail($id);
    }

    public function delete(int $id,$final = false){
        $record             = User::underMyControl()->findOrFail($id);
        if($final){
            $record->forceDelete();
        }else{
            $record->delete();
        }
        return true;
    }


    public function dataTable($draw){
        $filters = request()->input('filters', []);
        if (!request()->has('filters.has_name')) {
            $filters['has_name'] = '1';
        }

        $hasFilters = collect($filters)->filter(fn($v) => $v !== '')->isNotEmpty()
                   || request()->input('trash')
                   || request()->input('forCompany');

        // Lightweight queries just for counts — no selects, no withs, no subqueries
        $countQuery = User::underMyControl();
        $recordsTotal    = (clone $countQuery)->count();
        $recordsFiltered = $hasFilters ? (clone $countQuery)->search()->count() : $recordsTotal;

        // Actual data query — paginated, with relations only after LIMIT is applied by dataTable scope
        $hasAcquisitionTable = \Illuminate\Support\Facades\Schema::hasTable('user_acquisitions');
        $hasLegacyAcquisitionColumns = \Illuminate\Support\Facades\Schema::hasColumn('users', 'acq_source');
        $recordsQuery = User::underMyControl();

        $select = [
                'users.id',
                'users.image',
                'users.fullname',
                'users.email',
                'users.phone',
                'users.is_active',
                'users.is_allow_notify',
                'users.date_of_birth',
                'users.gender',
                'users.created_at',
                DB::raw('(SELECT MAX(o.created_at) FROM orders o WHERE o.client_id = users.id) as latest_order_at'),
                DB::raw('(SELECT COUNT(*) FROM orders o WHERE o.client_id = users.id AND o.status IN ("finished","delivered")) as orders_count'),
                DB::raw('(' . User::latestDeviceFieldSql('app_version') . ') as latest_app_version'),
                DB::raw('(' . User::latestDeviceFieldSql('last_seen_at') . ') as last_app_seen_at'),
                $hasAcquisitionTable
                    ? DB::raw($hasLegacyAcquisitionColumns
                        ? 'COALESCE((SELECT ua.acq_source FROM user_acquisitions ua WHERE ua.user_id = users.id), users.acq_source) as acq_source'
                        : '(SELECT ua.acq_source FROM user_acquisitions ua WHERE ua.user_id = users.id) as acq_source')
                    : ($hasLegacyAcquisitionColumns ? 'users.acq_source' : DB::raw('NULL as acq_source')),
            ];

        $records = $recordsQuery
            ->select($select)
            ->search()
            ->dataTable()
            ->get();

        // Lazy-load relations only on the small paginated set
        $records->load(['roles', 'profile.city', 'profile.district']);

        return [
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => UsersResource::collection($records)
        ];
    }

    public function order(array $list,$orderBy='order'){
        foreach ($list as  $value) {
            User::find($value['id'])->update([$orderBy=>$value['order']]);
        }
    }
    public function import(array $items){
        foreach ($items as  $index => $item) {
            $items[$index] = $this->storeOrUpdate($item,$item['id'] ?? null);
        }
        return $items;
    }
    public function comment(int $id,string $content,int | null $parent_id){
       return $this->commentingService->comment(
         User::class,
         $id,
         $content,
         request()->user()->id,
         $parent_id
       );
    }
    public function totalCount(){
        return User::underMyControl()->count();
    }
    public function trashCount(){
        return User::underMyControl()->onlyTrashed()->count();
    }
    public function restore(int $id){
        $record = User::onlyTrashed()->findOrFail($id);
        $record->restore();
        return $record;
    }
}
