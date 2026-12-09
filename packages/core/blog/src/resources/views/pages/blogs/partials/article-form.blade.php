@php
    $arabic = app()->getLocale() === 'ar';
    $languages = $arabic ? ['ar' => 'العربية', 'en' => 'English'] : ['en' => 'English', 'ar' => 'العربية'];
    $article = $item ?? null;
@endphp
<form class="form {{ ($embedded ?? false) ? 'operation-form' : '' }}" method="POST"
    action="{{ $article ? route('dashboard.blogs.edit', $article->id) : route('dashboard.blogs.create') }}"
    data-mode="{{ $article ? 'edit' : 'new' }}"
    @if ($embedded ?? false)
        id="website-article-form" data-save-event="website-article-saved"
    @else
        id="operation-form" data-id="{{ $article?->id }}" redirect-to="{{ route('dashboard.blogs.index') }}"
    @endif>
    @csrf
    <div class="card-body row g-4">
        <div class="col-md-6">
            <label class="form-label required" for="article-slug">{{ trans('slug') }}</label>
            <input id="article-slug" type="text" name="slug" class="form-control" value="{{ old('slug', $article?->slug) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label required" for="article-status">{{ trans('status') }}</label>
            <select class="form-select" name="status" id="article-status" required>
                @foreach (['pending' => $arabic ? 'مسودة' : 'Draft', 'publish' => $arabic ? 'منشور' : 'Published'] as $status => $label)
                    <option value="{{ $status }}" @selected(old('status', $article?->status ?? 'pending') === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="article-date">{{ $arabic ? 'تاريخ النشر' : 'Publication date' }}</label>
            <input id="article-date" type="datetime-local" name="published_at" class="form-control" step="1"
                value="{{ old('published_at', $article?->published_at ? str_replace(' ', 'T', substr((string) $article->published_at, 0, 19)) : '') }}">
        </div>

        <div class="col-12">
            <ul class="nav nav-tabs" role="tablist">
                @foreach ($languages as $locale => $label)
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" id="article-language-{{ $locale }}-tab"
                            data-bs-toggle="tab" data-bs-target="#article-language-{{ $locale }}" role="tab"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="article-language-{{ $locale }}">{{ $label }}</button>
                    </li>
                @endforeach
            </ul>
            <div class="tab-content pt-3">
                @foreach ($languages as $locale => $label)
                    @php($translation = $article?->translate($locale))
                    <div id="article-language-{{ $locale }}" class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                        role="tabpanel" aria-labelledby="article-language-{{ $locale }}-tab">
                        <div class="mb-3">
                            <label class="form-label required" for="article-title-{{ $locale }}">{{ trans('title') }}</label>
                            <input id="article-title-{{ $locale }}" type="text" class="form-control" name="translations[{{ $locale }}][title]"
                                dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" value="{{ old("translations.$locale.title", $translation?->title) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" id="article-content-{{ $locale }}-label">{{ trans('content') }}</label>
                            <div class="editor-container" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                                <div name="translations[{{ $locale }}][content]" data-initial-html="{{ old("translations.$locale.content", $translation?->content) }}"
                                    data-editor-label="article-content-{{ $locale }}-label"></div>
                            </div>
                            <div class="article-image-alt mt-3" hidden>
                                <label class="form-label" for="article-image-alt-{{ $locale }}">{{ $arabic ? 'وصف الصورة المحددة' : 'Selected image description' }}</label>
                                <input id="article-image-alt-{{ $locale }}" class="form-control article-image-alt-input" type="text" maxlength="500">
                            </div>
                        </div>
                        <div class="row g-3">
                            @foreach (['meta_title', 'meta_description'] as $field)
                                <div class="col-md-6">
                                    <label class="form-label" for="article-{{ $field }}-{{ $locale }}">{{ trans($field) }}</label>
                                    <input id="article-{{ $field }}-{{ $locale }}" type="text" class="form-control"
                                        name="translations[{{ $locale }}][{{ $field }}]" value="{{ old("translations.$locale.$field", $translation?->{$field}) }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @foreach (['image' => [1, trans('image')], 'gallery' => [5, trans('gallary')]] as $field => [$max, $label])
            <div class="col-md-6">
                <label class="form-label {{ $field === 'image' ? 'required' : '' }}" for="article-{{ $field }}">{{ $label }}</label>
                <div class="media-center-group form-control" data-max="{{ $max }}" data-type="{{ $field }}">
                    <input type="text" hidden name="{{ $field }}" value="{{ old($field, $article?->{$field}) }}">
                    <button id="article-{{ $field }}" type="button" class="btn btn-secondary media-center-load my-2" aria-label="{{ $label }}">
                        <i class="fa fa-file-upload" aria-hidden="true"></i>
                    </button>
                    <div class="input-gallery"></div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="{{ ($embedded ?? false) ? 'modal-footer' : 'card-footer' }}">
        @if ($embedded ?? false)
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ $arabic ? 'إغلاق' : 'Close' }}</button>
        @endif
        <button type="submit" class="btn btn-primary">{{ trans('save') }}</button>
    </div>
</form>
