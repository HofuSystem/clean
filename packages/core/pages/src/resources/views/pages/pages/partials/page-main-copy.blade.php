<div class="col-12 mt-3">
    <ul class="nav nav-tabs page-main-language-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="page-main-ar-tab" data-bs-toggle="tab" data-bs-target="#page-main-ar" type="button" role="tab" aria-controls="page-main-ar" aria-selected="true">العربية</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="page-main-en-tab" data-bs-toggle="tab" data-bs-target="#page-main-en" type="button" role="tab" aria-controls="page-main-en" aria-selected="false">English</button>
        </li>
    </ul>
    <div class="tab-content mt-3">
        @foreach (['ar', 'en'] as $locale)
            <div class="tab-pane fade {{ $locale === 'ar' ? 'show active' : '' }}" id="page-main-{{ $locale }}" role="tabpanel" aria-labelledby="page-main-{{ $locale }}-tab">
                <div class="row g-3">
                    @if ($isBlogIndex)
                        @php
                            $introduction = $item->blogIntroduction($locale);
                        @endphp
                        <div class="form-group mb-3 col-12">
                            <label class="required" for="title-{{ $locale }}">{{ app()->isLocale('ar') ? 'العنوان الرئيسي' : 'Main heading' }}</label>
                            <input id="title-{{ $locale }}" type="text" name="blog_intro[{{ $locale }}][title]" class="form-control"
                                maxlength="255" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" value="{{ old("blog_intro.$locale.title", $introduction['title']) }}">
                        </div>
                        <div class="form-group mb-3 col-12">
                            <label for="description-{{ $locale }}">{{ app()->isLocale('ar') ? 'العنوان الفرعي' : 'Subtitle' }}</label>
                            <input id="description-{{ $locale }}" type="text" name="blog_intro[{{ $locale }}][subtitle]" class="form-control"
                                maxlength="255" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" value="{{ old("blog_intro.$locale.subtitle", $introduction['subtitle']) }}">
                        </div>
                    @else
                    <div class="form-group mb-3 col-12">
                        <label class="required" for="title-{{ $locale }}">{{ $copyInSettings ? ($arabic ? 'اسم الصفحة' : 'Page name') : ($arabic ? 'العنوان الرئيسي' : 'Main heading') }}</label>
                        <input id="title-{{ $locale }}" type="text" name="translations[{{ $locale }}][title]" class="form-control" placeholder="{{ trans('Enter title') }}" value="{{ old("translations.$locale.title", $item?->translate($locale)?->title) }}">
                    </div>
                    <div class="form-group mb-3 col-12">
                        <label for="description-{{ $locale }}">{{ $arabic ? 'الوصف' : 'Description' }}</label>
                        <textarea id="description-{{ $locale }}" rows="4" name="translations[{{ $locale }}][description]" class="form-control" placeholder="{{ trans('Enter description') }}">{{ old("translations.$locale.description", $item?->translate($locale)?->description) }}</textarea>
                    </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
