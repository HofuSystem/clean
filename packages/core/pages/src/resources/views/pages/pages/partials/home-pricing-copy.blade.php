@php
    use Core\Pages\Services\HomepageSectionCopy;

    $arabic = app()->getLocale() === 'ar';
    $pricingCopy = $item->sections->firstWhere('template', 'home-pricing-copy');
    $languages = $arabic ? ['ar' => 'العربية', 'en' => 'English'] : ['en' => 'English', 'ar' => 'العربية'];
@endphp
<section class="page-faq-editor mt-3" aria-labelledby="home-price-table-heading" data-fields="title,small_title,description"
         data-static-template="home-pricing-copy" data-page-id="{{ $item->id }}" data-order-key=""
         data-create-url="{{ route('dashboard.sections.create') }}" data-edit-url="{{ route('dashboard.sections.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.sections.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.sections.edit') ? '1' : '0' }}">
    <div class="page-faq-list">
        <div class="page-faq-entry border rounded p-4 mb-2" data-id="{{ $pricingCopy?->id }}">
            <h4 id="home-price-table-heading">{{ $arabic ? 'جدول الأسعار بالقطعة' : 'Per-item pricing table' }}</h4>
            <div class="row g-4 mt-1">
                @foreach ($languages as $locale => $language)
                    @php $translation = $pricingCopy?->translate($locale, false); @endphp
                    <fieldset class="col-md-6">
                        <legend class="fs-6 fw-bold mb-3" lang="{{ $locale }}">{{ $language }}</legend>
                        {{-- Preserve the legacy subtitle when saving the table text. --}}
                        <input type="hidden" data-field="title" data-locale="{{ $locale }}" value="{{ HomepageSectionCopy::pricingSubtitle($locale, null, $translation?->title) }}">
                        <label class="form-label" for="home-price-table-title-{{ $locale }}">{{ $arabic ? 'عنوان الجدول' : 'Table heading' }}</label>
                        <input id="home-price-table-title-{{ $locale }}" class="form-control mb-3" data-field="small_title" data-locale="{{ $locale }}" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" maxlength="255" value="{{ $pricingCopy ? $translation?->small_title : HomepageSectionCopy::PRICE_TABLE_DEFAULTS[$locale]['small_title'] }}">
                        <label class="form-label" for="home-price-table-link-{{ $locale }}">{{ $arabic ? 'نص رابط قائمة الأسعار' : 'Price list link text' }}</label>
                        <input id="home-price-table-link-{{ $locale }}" class="form-control" data-field="description" data-locale="{{ $locale }}" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" maxlength="255" value="{{ $pricingCopy && blank($translation?->description) ? '' : HomepageSectionCopy::priceTableLinkLabel($locale, $translation?->description) }}">
                    </fieldset>
                @endforeach
            </div>
            @if (($pricingCopy && auth()->user()?->can('dashboard.sections.edit')) || (!$pricingCopy && auth()->user()?->can('dashboard.sections.create')))
                <button type="button" class="btn btn-primary page-faq-save mt-3">{{ $arabic ? 'حفظ نصوص الجدول' : 'Save table text' }}</button>
            @endif
            <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
        </div>
    </div>
</section>
