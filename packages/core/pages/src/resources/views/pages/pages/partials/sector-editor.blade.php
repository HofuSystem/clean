@php $featureMode = $featureMode ?? 'b2b'; @endphp
<section class="page-faq-editor" data-fields="{{ $featureMode === 'b2b' ? 'title,description,bullets_text' : 'title,description' }}" data-optional-fields="bullets_text" data-summary-field="title" data-order-key="sort_order" data-static-section="{{ $featureMode }}"
         data-create-url="{{ route('dashboard.features.create') }}" data-edit-url="{{ route('dashboard.features.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.features.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.features.edit') ? '1' : '0' }}">
    <h4>{{ $featureMode === 'b2b' ? (app()->getLocale() === 'ar' ? 'بطاقات قطاعات الأعمال' : 'Business sector cards') : (app()->getLocale() === 'ar' ? 'بطاقات مميزات التطبيق' : 'App feature cards') }}</h4>
    <div class="page-faq-list">
        @foreach ($pageSectors as $sector)
            @include('pages::pages.pages.partials.sector-entry', ['sector' => $sector])
        @endforeach
    </div>
    @can('dashboard.features.create')
        <button type="button" class="btn btn-outline-primary page-faq-add mt-2">{{ app()->getLocale() === 'ar' ? 'إضافة قطاع' : 'Add sector' }}</button>
        <template class="page-faq-template">@include('pages::pages.pages.partials.sector-entry', ['sector' => null])</template>
    @endcan
</section>
