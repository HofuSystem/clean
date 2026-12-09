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
                    @elseif ($introFields)
                        @php
                            $values = \Core\Pages\Services\WebsitePageIntroduction::editorValues($item, $locale);
                            $labels = [
                                'title' => $arabic ? 'العنوان الرئيسي' : 'Main heading',
                                'small_title' => $arabic ? 'العنوان الفرعي' : 'Subtitle',
                                'description' => $arabic ? 'الوصف' : 'Description',
                            ];
                            $fieldIds = ['title' => 'title', 'small_title' => 'subtitle', 'description' => 'description'];
                        @endphp
                        @foreach ($introFields as $field)
                            <div class="form-group mb-3 col-12 page-introduction-field" data-cms-omit="true">
                                <label class="{{ $field === 'title' ? 'required' : '' }}" for="{{ $fieldIds[$field] }}-{{ $locale }}">{{ $labels[$field] }}</label>
                                @if ($field === 'description')
                                    <textarea id="description-{{ $locale }}" class="form-control" rows="3" maxlength="10000"
                                        dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
                                        name="page_introduction[{{ $locale }}][description]">{{ $values[$field] }}</textarea>
                                    @if ($pageSlug === 'pricing')
                                        <small class="text-muted">{{ $arabic ? 'تُقرأ :clothes_duration و‎:free_delivery من الإعدادات. ضع جملة التوصيل المجاني في سطر مستقل لتُخفى عند غياب الحد.' : 'Use :clothes_duration and :free_delivery for configured values. Put the free-delivery copy on a separate line so it can be hidden when the threshold is absent.' }}</small>
                                    @elseif (in_array($pageSlug, ['coverage', 'riyadh'], true))
                                        <small class="text-muted">{{ $arabic ? 'يُستبدل :count بعدد الأحياء المعروضة.' : ':count shows the number of displayed districts.' }}</small>
                                    @endif
                                @else
                                    <input id="{{ $fieldIds[$field] }}-{{ $locale }}" type="text" class="form-control" maxlength="255"
                                        dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
                                        name="page_introduction[{{ $locale }}][{{ $field }}]" value="{{ $values[$field] }}">
                                @endif
                            </div>
                        @endforeach
                    @else
                    <div class="form-group mb-3 col-12">
                        <label class="required" for="title-{{ $locale }}">{{ $arabic ? 'العنوان الرئيسي' : 'Main heading' }}</label>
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
