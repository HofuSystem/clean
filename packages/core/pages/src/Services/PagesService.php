<?php

namespace Core\Pages\Services;

use App\Support\WebsiteRiyadhDistricts;
use App\Support\WebsiteServicePages;
use Core\Comments\Services\CommentingService;
use Core\Pages\Models\Page;
use Core\Pages\DataResources\PagesResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class PagesService
{
    public function __construct(protected CommentingService $commentingService,protected SectionsService $sectionsService){}

    public function selectable($cols = [],$with = [],$scopes = []){
        $query = Page::underMyControl()->select($cols)->with($with);
        foreach($scopes as $scope){
            $query = $query->$scope();
        } 
        return $query->get();
    }

    public function storeOrUpdate(array $data = [],$id = null){
        $recordData = array_filter($data,fn($key) => in_array($key, ['slug','image','is_active','translations']),ARRAY_FILTER_USE_KEY);
        if (!empty($data['blog_intro'])) {
            $page = Page::whereKey($id)->whereIn('slug', Page::BLOG_INDEX_SLUGS)->lockForUpdate()->firstOrFail();
            $section = $page->blogIntroductionSection();
            $this->sectionsService->storeOrUpdate([
                'page_id' => $page->id,
                'template' => 'blog-intro',
                'translations' => collect($data['blog_intro'])->map(fn ($copy) => [
                    'title' => $copy['title'],
                    'small_title' => $copy['subtitle'] ?? null,
                ])->all(),
            ], $section?->id);

            unset($recordData['slug']);
            $page->update($recordData);
            return $page;
        }
        $introduction = $data['page_introduction'] ?? [];
        if ($introduction) {
            $record = Page::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->saveIntroduction($record, $introduction);
            $record->update($recordData);
        } else {
            $record = Page::updateOrCreate(['id' => $id], $recordData);
        }
        
        if(array_key_exists('sections', $data)){
            $sectionsItems = $data['sections'] ?? [];
            $savedIds = [];

            foreach ($sectionsItems as $index => $itemValues) {
                $sectionId = $itemValues['id'] ?? null;
                // Only update section ids that belong to this page. New ids are
                // created through the page relation so edits cannot move or edit
                // another page's section by submitting a crafted id.
                if ($sectionId) {
                    $existing = $record->sections()->whereKey($sectionId)->first();
                    if (!$existing) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'sections' => trans('Invalid section for this page'),
                        ]);
                    }
                }

                $itemValues['page_id'] = $record->id;
                $itemValues['order'] = $index;
                $section = $this->sectionsService->storeOrUpdate($itemValues, $sectionId);
                $savedIds[] = $section->id;
            }

            $sectionsToDelete = $record->sections()->where(fn ($query) => $query
                ->whereNull('template')->orWhere('template', '!=', WebsitePageIntroduction::TEMPLATE));
            if ($savedIds) {
                $sectionsToDelete->whereNotIn('id', $savedIds);
            }
            $sectionsToDelete->delete();
        }

        if (array_key_exists('sections_order', $data)) {
            $ids = array_map('intval', $data['sections_order'] ?? []);
            if ($record->sections()->whereIn('id', $ids)->count() !== count($ids)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'sections_order' => trans('Invalid section for this page'),
                ]);
            }
            foreach ($ids as $index => $sectionId) {
                $record->sections()->whereKey($sectionId)->update(['order' => $index + 1]);
            }
        }
           
        return $record;
    }

    private function saveIntroduction(Page $page, array $locales): void
    {
        $fields = WebsitePageIntroduction::fields($page->slug);
        if (!$fields) {
            throw \Illuminate\Validation\ValidationException::withMessages(['page_introduction' => trans('Invalid section for this page')]);
        }

        $section = $page->sections()->where('template', WebsitePageIntroduction::TEMPLATE)->first();
        $translations = [];
        foreach (Arr::only($locales, ['ar', 'en']) as $locale => $copy) {
            $copy = Arr::only($copy, $fields);
            if (!$copy) continue;
            $translations[$locale] = array_map(fn ($value) => $value ?? '', $copy);
            if (!isset($copy['title']) && !$section?->translate($locale)) {
                $translations[$locale]['title'] = '';
            }
        }
        if ($translations) {
            $this->sectionsService->storeOrUpdate([
                'page_id' => $page->id,
                'template' => WebsitePageIntroduction::TEMPLATE,
                'translations' => $translations,
            ], $section?->id);
        }
    }

    public function get(int $id){
        return  Page::findOrFail($id);
    }

    public function delete(int $id,$final = false){
        $record             = Page::underMyControl()->where('id',$id)->first();
        if($final){
            $record->forceDelete();
        }else{
            $record->delete();
        }
        return true;
    }

    public function dataTable($draw){
        $pages = request()->boolean('trash') ? Page::underMyControl()->onlyTrashed() : $this->primaryPages();
        $recordsTotal       = (clone $pages)->count();
        $recordsFiltered    = (clone $pages)->search()->count();
        $records            = $pages->with('translations')->select(['id','image','is_active'])
        ->search()->dataTable()->get();
        
        return [
            'draw'              => $draw,
            'recordsTotal'      => $recordsTotal,
            'recordsFiltered'   => $recordsFiltered,
            'data'              => PagesResource::collection($records)
        ];
    }

    private function primaryPages(): Builder
    {
        $childSlugs = array_merge(...array_values($this->childGroups()));

        return Page::underMyControl()->whereNotIn('slug', $childSlugs);
    }

    /** Resolve the existing CMS parents without changing any public slugs. */
    private function childGroups(): array
    {
        $parents = Page::underMyControl()->whereIn('slug', ['services', 'coverage', 'riyadh'])
            ->orderByDesc('is_active')->orderBy('id')->get(['id', 'slug']);

        $groups = [];
        $services = $parents->firstWhere('slug', 'services');
        if ($services) {
            $groups[$services->id] = WebsiteServicePages::SLUGS;
        }
        $coverage = $parents->first(fn (Page $page) => in_array($page->slug, ['coverage', 'riyadh'], true));
        if ($coverage) {
            $groups[$coverage->id] = array_map(fn (string $slug) => 'riyadh/'.$slug, array_keys(WebsiteRiyadhDistricts::content()));
        }

        return $groups;
    }

    public function hierarchy(?Page $page): array
    {
        $parentPage = null;
        $childPages = collect();
        if ($page) {
            $groups = $this->childGroups();
            if (isset($groups[$page->id])) {
                $childPages = Page::underMyControl()->whereIn('slug', $groups[$page->id])
                    ->with('translations')->orderBy('id')->get();
            } else {
                foreach ($groups as $parentId => $slugs) {
                    if (in_array($page->slug, $slugs, true)) {
                        $parentPage = Page::underMyControl()->with('translations')->find($parentId);
                        break;
                    }
                }
            }
        }

        return compact('parentPage', 'childPages');
    }

    public function order(array $list,$orderBy='order'){
        foreach ($list as  $value) {
            Page::underMyControl()->find($value['id'])->update([$orderBy=>$value['order']]);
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
         Page::class,
         $id,
         $content,
         request()->user()->id,
         $parent_id
       );
    }
    public function totalCount(){
        return $this->primaryPages()->count();
    }
    public function trashCount(){
        return Page::underMyControl()->onlyTrashed()->count();
    }
    public function restore(int $id){
        $record = Page::onlyTrashed()->findOrFail($id);
        $record->restore();
        return $record;
    }
}
