@php
    $privacy = $pageSlug === 'privacy';
    $prefix = $privacy ? 'policy' : 'terms';
    $heading = $privacy
        ? ($arabic ? 'نص سياسة الخصوصية' : 'Privacy policy text')
        : ($arabic ? 'نص الشروط والأحكام' : 'Terms and conditions text');
    $locales = $arabic ? ['ar' => 'العربية', 'en' => 'English'] : ['en' => 'English', 'ar' => 'العربية'];
@endphp
<section aria-labelledby="legal-copy-heading">
    <h3 id="legal-copy-heading">{{ $heading }}</h3>
    @if ($canEditWebsitePageSettings ?? false)
        <ul class="nav nav-tabs" role="tablist">
            @foreach ($locales as $locale => $language)
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" role="tab"
                        id="legal-copy-{{ $locale }}-tab" data-bs-toggle="tab" data-bs-target="#legal-copy-{{ $locale }}"
                        aria-controls="legal-copy-{{ $locale }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $language }}</button>
                </li>
            @endforeach
        </ul>
        <div class="tab-content mt-3">
            @foreach ($locales as $locale => $language)
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="legal-copy-{{ $locale }}"
                    role="tabpanel" aria-labelledby="legal-copy-{{ $locale }}-tab">
                    @php($key = $prefix.'_'.$locale)
                    <div class="editor-container page-legal-editor" data-cms-omit="true" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                        <div class="page-legal-copy" name="website_page_settings[{{ $key }}]"
                            data-editor-label="legal-copy-heading" data-initial-html="{{ $websitePageSettings[$key] ?? '' }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted">{{ $arabic ? 'تعديل النص يتطلب صلاحية الإعدادات العامة.' : 'Editing this text requires general settings permission.' }}</p>
    @endif
</section>
