<details class="col-12 mt-3 page-advanced-settings" id="page-advanced-settings">
    <summary>{{ $arabic ? 'إعدادات الصفحة والبحث والمشاركة' : 'Page, search and sharing settings' }}</summary>
    <div class="row mt-3">
        @if ($copyInSettings)
            @include('pages::pages.pages.partials.page-main-copy')
        @endif
        @unless ($isBlogIndex)
            <div class="form-group mb-3 col-12 col-xl-6">
                <label class="required" for="slug">{{ trans('slug') }}</label>
                <input id="slug" type="text" name="slug" class="form-control "
                    placeholder="{{ trans('Enter slug') }} "
                    value="@if (isset($item)) {{ $item->slug }} @endif">

            </div>
        @endunless
        <div class="form-group mb-3 col-12 col-xl-6">
            <label class="required" for="image">{{ trans('image') }}</label>
            <div class="media-center-group form-control" data-max="1" data-type="image">
                <input type="text" hidden="hidden" class="form-control" name="image"
                    value="{{ old('image', $item->image ?? null) }}">
                <button type="button" class="btn btn-secondary media-center-load"
                    style="margin-top: 10px;"><i class="fa fa-file-upload"></i></button>
                <div class="input-gallery"></div>
            </div>
        </div>

        <div class="form-group mb-3 col-12 col-xl-6">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                    @checked(isset($item) and $item->is_active)>
                <label class="form-check-label" for="is_active">{{ trans('is active') }}</label>
            </div>

        </div>

        <div class="col-12 mt-3">
            <div class="card page-seo-card border border-dashed border-primary-subtle">
                <div class="card-header py-2">
                    <div>
                        <h3 class="card-title mb-1">إعدادات الظهور في البحث والمشاركة</h3>
                        <div class="text-muted">تحكم مستقل بعنوان ووصف وصورة نتائج البحث، وببيانات معاينة الرابط عند مشاركته.</div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <ul class="nav nav-tabs nav-line-tabs mb-3 fs-6" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="page-seo-ar-tab" data-bs-toggle="tab" data-bs-target="#page-seo-ar" type="button" role="tab" aria-selected="true">العربية</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="page-seo-en-tab" data-bs-toggle="tab" data-bs-target="#page-seo-en" type="button" role="tab" aria-selected="false">English</button>
                        </li>
                    </ul>
                    <div class="tab-content">
                        @foreach (['ar', 'en'] as $locale)
                            @php $pageTranslation = $item?->translate($locale); @endphp
                            <div class="tab-pane fade {{ $locale === 'ar' ? 'show active' : '' }}" id="page-seo-{{ $locale }}" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-12 col-xl-6">
                                        <h4 class="mb-3">نتائج البحث في Google</h4>
                                        <div class="mb-3">
                                            <label class="form-label">عنوان SEO</label>
                                            <input type="text" name="translations[{{ $locale }}][meta_title]" class="form-control" maxlength="500" value="{{ old("translations.$locale.meta_title", $pageTranslation?->meta_title) }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">وصف SEO</label>
                                            <textarea name="translations[{{ $locale }}][meta_description]" class="form-control" rows="3" maxlength="1000">{{ old("translations.$locale.meta_description", $pageTranslation?->meta_description) }}</textarea>
                                        </div>
                                        <div>
                                            <label class="form-label">صورة نتائج البحث</label>
                                            <div class="media-center-group form-control" data-max="1" data-type="image">
                                                <input type="text" hidden name="translations[{{ $locale }}][seo_image]" value="{{ old("translations.$locale.seo_image", $pageTranslation?->seo_image) }}">
                                                <button type="button" class="btn btn-secondary media-center-load mt-2"><i class="fa fa-file-upload"></i></button>
                                                <div class="input-gallery"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-xl-6">
                                        <h4 class="mb-3">معاينة الرابط عند المشاركة</h4>
                                        <div class="mb-3">
                                            <label class="form-label">عنوان المشاركة</label>
                                            <input type="text" name="translations[{{ $locale }}][social_share_title]" class="form-control" maxlength="500" value="{{ old("translations.$locale.social_share_title", $pageTranslation?->social_share_title ?: ($pageTranslation?->meta_title ?: $pageTranslation?->title)) }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">وصف المشاركة</label>
                                            <textarea name="translations[{{ $locale }}][social_share_description]" class="form-control" rows="3" maxlength="1000">{{ old("translations.$locale.social_share_description", $pageTranslation?->social_share_description ?: ($pageTranslation?->meta_description ?: $pageTranslation?->description)) }}</textarea>
                                        </div>
                                        <div>
                                            <label class="form-label">صورة المشاركة</label>
                                            <div class="media-center-group form-control" data-max="1" data-type="image">
                                                <input type="text" hidden name="translations[{{ $locale }}][social_share_image]" value="{{ old("translations.$locale.social_share_image", $pageTranslation?->social_share_image ?: ($pageTranslation?->seo_image ?: ($item?->image))) }}">
                                                <button type="button" class="btn btn-secondary media-center-load mt-2"><i class="fa fa-file-upload"></i></button>
                                                <div class="input-gallery"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</details>
