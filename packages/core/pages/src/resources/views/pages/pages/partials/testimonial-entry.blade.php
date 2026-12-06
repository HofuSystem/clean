@php
    $arReview = $review?->translate('ar', false);
    $enReview = $review?->translate('en', false);
@endphp
<details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $review?->id }}">
    <summary class="fw-bold page-faq-summary">{{ (app()->getLocale() === 'ar' ? $arReview?->name : $enReview?->name) ?: (app()->getLocale() === 'ar' ? 'رأي جديد' : 'New review') }}</summary>
    <div class="row g-3 mt-1">
        @foreach (['ar' => $arReview, 'en' => $enReview] as $locale => $translation)
            <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                @foreach (['name' => ['الاسم', 'Name'], 'title' => ['العنوان', 'Title'], 'location' => ['الموقع', 'Location'], 'body' => ['الرأي', 'Review']] as $field => $labels)
                    <label class="form-label mt-2">{{ $labels[app()->getLocale() === 'ar' ? 0 : 1] }} ({{ $locale === 'ar' ? 'العربية' : 'English' }})</label>
                    @if ($field === 'body')
                        <textarea class="form-control" data-field="{{ $field }}" data-locale="{{ $locale }}" rows="3">{{ $translation?->{$field} }}</textarea>
                    @else
                        <input class="form-control {{ $field === 'name' ? 'page-faq-question' : '' }}" data-field="{{ $field }}" data-locale="{{ $locale }}" value="{{ $translation?->{$field} }}">
                    @endif
                @endforeach
            </div>
        @endforeach
        <div class="col-md-6"><label class="form-label">{{ app()->getLocale() === 'ar' ? 'الصورة' : 'Photo' }}</label>
            <div class="media-center-group form-control" data-max="1" data-type="image">
                <input type="hidden" class="page-resource-avatar" value="{{ $review?->avatar }}">
                <button type="button" class="btn btn-secondary media-center-load">{{ app()->getLocale() === 'ar' ? 'اختيار صورة' : 'Choose photo' }}</button>
                <div class="input-gallery"></div>
            </div>
        </div>
        <div class="col-md-3"><label class="form-label">{{ app()->getLocale() === 'ar' ? 'التقييم' : 'Rating' }}</label><select class="form-select page-resource-rating">@for ($rating = 1; $rating <= 5; $rating++)<option value="{{ $rating }}" @selected((int) ($review?->rating ?? 5) === $rating)>{{ $rating }}</option>@endfor</select></div>
        <div class="col-md-3 d-flex align-items-end"><label><input type="checkbox" class="page-resource-active" {{ ($review?->is_active ?? true) ? 'checked' : '' }}> {{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}</label></div>
    </div>
    <div class="d-flex gap-2 mt-3">
        @if (($review && auth()->user()?->can('dashboard.testimonials.edit')) || (!$review && auth()->user()?->can('dashboard.testimonials.create')))
            <button type="button" class="btn btn-primary page-faq-save">{{ app()->getLocale() === 'ar' ? 'حفظ الرأي' : 'Save review' }}</button>
        @endif
        @can('dashboard.testimonials.delete')
            <button type="button" class="btn btn-outline-danger page-faq-delete" {{ $review ? '' : 'hidden' }}>{{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}</button>
        @endcan
    </div>
    <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
</details>
