<?php

namespace Core\Pages\Services;

use Core\Comments\Services\CommentingService;
use Core\Pages\Models\Feature;
use Core\Pages\DataResources\FeaturesResource;

class FeaturesService
{
    public function __construct(protected CommentingService $commentingService){}

    public function selectable($cols = [],$with = [],$scopes = []){
        $query = Feature::underMyControl()->select($cols)->with($with);
        foreach($scopes as $scope){
            $query = $query->$scope();
        } 
        return $query->get();
    }

    public function storeOrUpdate(array $data = [],$id = null){
        $recordData = array_filter($data,fn($key) => in_array($key, ['icon','image','section','is_active','sort_order','translations']),ARRAY_FILTER_USE_KEY);
        if (($recordData['section'] ?? null) === 'b2b') {
            $recordData['sector_bullets_managed'] = true;
        }
        if (!$id && !filled($recordData['sort_order'] ?? null)) {
            $recordData['sort_order'] = (Feature::max('sort_order') ?? 0) + 1;
        } elseif (array_key_exists('sort_order', $recordData) && !filled($recordData['sort_order'])) {
            $recordData['sort_order'] = null;
        }
        $record     = Feature::updateOrCreate(['id' => $id],$recordData);
        
        
        return $record;
    }

    public function get(int $id){
        return  Feature::findOrFail($id);
    }

    public function delete(int $id,$final = false){
        $record             = Feature::underMyControl()->where('id',$id)->first();
        if($final){
            $record->forceDelete();
        }else{
            $record->delete();
        }
        return true;
    }

    public function dataTable($draw){

        $recordsTotal       = Feature::underMyControl()->count();
        $recordsFiltered    = Feature::underMyControl()->search()->count();
        $records            = Feature::underMyControl()->with('translations')->select(['id','icon','section','is_active'])
        ->search()->dataTable()->get();
        
        return [
            'draw'              => $draw,
            'recordsTotal'      => $recordsTotal,
            'recordsFiltered'   => $recordsFiltered,
            'data'              => FeaturesResource::collection($records)
        ];
    }

    public function order(array $list,$orderBy='order'){
        foreach ($list as  $value) {
            Feature::underMyControl()->find($value['id'])->update([$orderBy=>$value['order']]);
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
         Feature::class,
         $id,
         $content,
         request()->user()->id,
         $parent_id
       );
    }
    public function totalCount(){
        return Feature::underMyControl()->count();
    }
    public function trashCount(){
        return Feature::underMyControl()->onlyTrashed()->count();
    }
    public function restore(int $id){
        $record = Feature::onlyTrashed()->findOrFail($id);
        $record->restore();
        return $record;
    }
}
