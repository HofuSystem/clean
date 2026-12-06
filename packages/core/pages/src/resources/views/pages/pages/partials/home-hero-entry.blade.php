<details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $heroEntry?->id }}">
    <summary class="fw-bold page-faq-summary">{{ $heroEntry?->translate(app()->getLocale(), false)?->title ?: (app()->getLocale() === 'ar' ? 'عنصر جديد' : 'New item') }}</summary>
    <div class="row g-3 mt-1">
        @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
            @php $translation = $heroEntry?->translate($locale, false); @endphp
            <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                <label class="form-label">{{ $isStatistic ? (app()->getLocale() === 'ar' ? 'وصف الرقم' : 'Statistic label') : (app()->getLocale() === 'ar' ? 'النقطة' : 'Point') }} ({{ $language }})</label>
                <input class="form-control page-faq-question" data-field="title" data-locale="{{ $locale }}" maxlength="255" value="{{ $translation?->title }}">
                @if ($isStatistic)
                    <label class="form-label mt-2">{{ app()->getLocale() === 'ar' ? 'الرقم' : 'Value' }} ({{ $language }})</label>
                    <input class="form-control" data-field="small_title" data-locale="{{ $locale }}" maxlength="255" value="{{ $translation?->small_title }}">
                @endif
            </div>
        @endforeach
    </div>
    <div class="d-flex gap-2 mt-3">
        @if (($heroEntry && auth()->user()?->can('dashboard.sections.edit')) || (!$heroEntry && auth()->user()?->can('dashboard.sections.create')))
            <button type="button" class="btn btn-primary page-faq-save">{{ app()->getLocale() === 'ar' ? 'حفظ العنصر' : 'Save item' }}</button>
        @endif
        @can('dashboard.sections.delete')
            <button type="button" class="btn btn-outline-danger page-faq-delete" {{ $heroEntry ? '' : 'hidden' }}>{{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}</button>
        @endcan
    </div>
    <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
</details>
