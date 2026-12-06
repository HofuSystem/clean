@php
    $arComparison = $comparison?->translate('ar', false);
    $enComparison = $comparison?->translate('en', false);
@endphp
<details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $comparison?->id }}">
    <summary class="fw-bold page-faq-summary">{{ (app()->getLocale() === 'ar' ? $arComparison?->point : $enComparison?->point) ?: (app()->getLocale() === 'ar' ? 'مقارنة جديدة' : 'New comparison') }}</summary>
    <div class="row g-3 mt-1">
        @foreach (['ar' => $arComparison, 'en' => $enComparison] as $locale => $translation)
            <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                @foreach (['point' => ['نقطة المقارنة', 'Comparison point'], 'us_text' => ['كلين ستيشن', 'Clean Station'], 'them_text' => ['المغسلة التقليدية', 'Traditional laundry']] as $field => $labels)
                    <label class="form-label mt-2">{{ $labels[app()->getLocale() === 'ar' ? 0 : 1] }} ({{ $locale === 'ar' ? 'العربية' : 'English' }})</label>
                    <input class="form-control {{ $field === 'point' ? 'page-faq-question' : '' }}" data-field="{{ $field }}" data-locale="{{ $locale }}" value="{{ $translation?->{$field} }}">
                @endforeach
            </div>
        @endforeach
        <div class="col-md-3"><label class="form-label">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Order' }}</label><input type="number" min="0" class="form-control page-faq-order" value="{{ $comparison?->order }}"></div>
        <div class="col-md-3 d-flex align-items-end"><label><input type="checkbox" class="page-resource-active" {{ ($comparison?->is_active ?? true) ? 'checked' : '' }}> {{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}</label></div>
    </div>
    <div class="d-flex gap-2 mt-3">
        @if (($comparison && auth()->user()?->can('dashboard.comparisons.edit')) || (!$comparison && auth()->user()?->can('dashboard.comparisons.create')))
            <button type="button" class="btn btn-primary page-faq-save">{{ app()->getLocale() === 'ar' ? 'حفظ المقارنة' : 'Save comparison' }}</button>
        @endif
        @can('dashboard.comparisons.delete')
            <button type="button" class="btn btn-outline-danger page-faq-delete" {{ $comparison ? '' : 'hidden' }}>{{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}</button>
        @endcan
    </div>
    <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
</details>
