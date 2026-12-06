@php
    $arabicFaq = $faq?->translate('ar', false);
    $englishFaq = $faq?->translate('en', false);
@endphp
<details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $faq?->id }}">
    <summary class="fw-bold page-faq-summary">{{ (app()->getLocale() === 'ar' ? $arabicFaq?->question : $englishFaq?->question) ?: (app()->getLocale() === 'ar' ? 'سؤال جديد' : 'New question') }}</summary>
    <div class="row g-3 mt-1">
        @foreach (['ar' => $arabicFaq, 'en' => $englishFaq] as $locale => $translation)
            <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                <label class="form-label">{{ $locale === 'ar' ? 'السؤال بالعربية' : 'Question in English' }}</label>
                <input class="form-control page-faq-question" data-field="question" data-locale="{{ $locale }}" maxlength="255" value="{{ $translation?->question }}">
                <label class="form-label mt-2">{{ $locale === 'ar' ? 'الإجابة بالعربية' : 'Answer in English' }}</label>
                <textarea class="form-control page-faq-answer" data-field="answer" data-locale="{{ $locale }}" maxlength="255" rows="3">{{ $translation?->answer }}</textarea>
            </div>
        @endforeach
        <div class="col-md-3">
            <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Order' }}</label>
            <input type="number" min="0" max="1000000000" class="form-control page-faq-order" value="{{ $faq?->sort_order }}">
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        @if (($faq && auth()->user()?->can('dashboard.faqs.edit')) || (!$faq && auth()->user()?->can('dashboard.faqs.create')))
            <button type="button" class="btn btn-primary page-faq-save">{{ app()->getLocale() === 'ar' ? 'حفظ السؤال' : 'Save question' }}</button>
        @endif
        @can('dashboard.faqs.delete')
            <button type="button" class="btn btn-outline-danger page-faq-delete" {{ $faq ? '' : 'hidden' }}>{{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}</button>
        @endcan
    </div>
    <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
</details>
