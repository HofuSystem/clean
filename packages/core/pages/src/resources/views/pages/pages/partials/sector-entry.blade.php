@php
    $arSector = $sector?->translate('ar', false);
    $enSector = $sector?->translate('en', false);
@endphp
<details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $sector?->id }}">
    <summary class="fw-bold page-faq-summary">{{ (app()->getLocale() === 'ar' ? $arSector?->title : $enSector?->title) ?: (app()->getLocale() === 'ar' ? 'قطاع جديد' : 'New sector') }}</summary>
    <div class="row g-3 mt-1">
        @foreach (['ar' => $arSector, 'en' => $enSector] as $locale => $translation)
            @php
                $bullets = $translation?->bullets_text;
                if ($featureMode === 'b2b' && $sector && !$sector->sector_bullets_managed && $bullets === null) $bullets = implode("\n", \App\Support\B2BSectorDefaults::bullets($sector->id, $locale));
            @endphp
            <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                <label class="form-label">{{ $locale === 'ar' ? 'العنوان بالعربية' : 'Title in English' }}</label>
                <input class="form-control page-faq-question" data-field="title" data-locale="{{ $locale }}" maxlength="255" value="{{ $translation?->title }}">
                <label class="form-label mt-2">{{ $locale === 'ar' ? 'الوصف بالعربية' : 'Description in English' }}</label>
                <textarea class="form-control" data-field="description" data-locale="{{ $locale }}" maxlength="1000" rows="3">{{ $translation?->description }}</textarea>
                @if ($featureMode === 'b2b')
                    <label class="form-label mt-2">{{ $locale === 'ar' ? 'النقاط بالعربية، كل نقطة بسطر' : 'Points in English, one per line' }}</label>
                    <textarea class="form-control" data-field="bullets_text" data-locale="{{ $locale }}" maxlength="3000" rows="3">{{ $bullets }}</textarea>
                @endif
            </div>
        @endforeach
        <div class="col-md-6"><label class="form-label">{{ app()->getLocale() === 'ar' ? 'الأيقونة' : 'Icon' }}</label><input class="form-control page-resource-icon" value="{{ $sector?->icon ?? 'fa-solid fa-building' }}"></div>
        @if ($featureMode === 'b2c')
            <div class="col-md-6"><label class="form-label">{{ app()->getLocale() === 'ar' ? 'صورة الميزة' : 'Feature image' }}</label><div class="media-center-group form-control" data-max="1" data-type="image"><input type="hidden" class="page-resource-image" value="{{ $sector?->image }}"><button type="button" class="btn btn-secondary media-center-load">{{ app()->getLocale() === 'ar' ? 'اختيار صورة' : 'Choose image' }}</button><div class="input-gallery"></div></div></div>
        @else
        <div class="col-md-3"><label class="form-label">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Order' }}</label><input type="number" min="0" max="1000000000" class="form-control page-faq-order" value="{{ $sector?->sort_order }}"></div>
        <div class="col-md-3 d-flex align-items-end"><label><input type="checkbox" class="page-resource-active" {{ ($sector?->is_active ?? true) ? 'checked' : '' }}> {{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}</label></div>
        @endif
    </div>
    <div class="d-flex gap-2 mt-3">
        @if (($sector && auth()->user()?->can('dashboard.features.edit')) || (!$sector && auth()->user()?->can('dashboard.features.create')))
            <button type="button" class="btn btn-primary page-faq-save">{{ app()->getLocale() === 'ar' ? 'حفظ القطاع' : 'Save sector' }}</button>
        @endif
        @can('dashboard.features.delete')
            <button type="button" class="btn btn-outline-danger page-faq-delete" {{ $sector ? '' : 'hidden' }}>{{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}</button>
        @endcan
    </div>
    <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
</details>
