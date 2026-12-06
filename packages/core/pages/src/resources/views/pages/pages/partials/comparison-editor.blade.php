<section class="page-faq-editor" data-fields="point,us_text,them_text" data-summary-field="point" data-order-key="order"
         data-create-url="{{ route('dashboard.comparisons.create') }}" data-edit-url="{{ route('dashboard.comparisons.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.comparisons.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.comparisons.edit') ? '1' : '0' }}">
    <h4>{{ app()->getLocale() === 'ar' ? 'جدول المقارنة' : 'Comparison table' }}</h4>
    <div class="page-faq-list">
        @foreach ($pageComparisons as $comparison)
            @include('pages::pages.pages.partials.comparison-entry', ['comparison' => $comparison])
        @endforeach
    </div>
    @can('dashboard.comparisons.create')
        <button type="button" class="btn btn-outline-primary page-faq-add mt-2">{{ app()->getLocale() === 'ar' ? 'إضافة مقارنة' : 'Add comparison' }}</button>
        <template class="page-faq-template">@include('pages::pages.pages.partials.comparison-entry', ['comparison' => null])</template>
    @endcan
</section>
