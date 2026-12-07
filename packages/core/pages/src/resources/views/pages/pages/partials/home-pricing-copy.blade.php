@php
    $pricingCopy = $item->sections->firstWhere('template', 'home-pricing-copy');
    $defaults = [
        'ar' => ['الأسعار', 'أو بالقطعة، حسب الخدمة', 'قائمة الأسعار كاملة ←'],
        'en' => ['Pricing', 'Or per item, by service', 'Full price list →'],
    ];
@endphp
<section class="page-faq-editor mt-4" data-fields="title,small_title,description" data-summary-field="title"
         data-static-template="home-pricing-copy" data-page-id="{{ $item->id }}" data-order-key=""
         data-create-url="{{ route('dashboard.sections.create') }}" data-edit-url="{{ route('dashboard.sections.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.sections.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.sections.edit') ? '1' : '0' }}">
    <h5>{{ app()->getLocale() === 'ar' ? 'نصوص جدول الأسعار' : 'Pricing table text' }}</h5>
    <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'أسعار الحقائب والقطع من منتجات النظام، وشارة الأكثر طلباً من الطلبات. أوصاف عدد القطع ونوع الخدمة لبعض الحقائب ما زالت ثابتة.' : 'Bag and item prices come from system products; the popular badge comes from orders. Some bag quantity and service descriptions are still fixed.' }}</p>
    <div class="page-faq-list">
        <details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $pricingCopy?->id }}" open>
            <summary class="fw-bold page-faq-summary">{{ app()->getLocale() === 'ar' ? 'نصوص قسم الأسعار' : 'Pricing section text' }}</summary>
            <div class="row g-3 mt-1">
                @foreach ($defaults as $locale => $fallback)
                    @php $translation = $pricingCopy?->translate($locale, false); @endphp
                    <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                        @foreach (['title' => ['التصنيف أعلى العنوان', 'Label above heading'], 'small_title' => ['عنوان جدول القطع', 'Item table heading'], 'description' => ['نص رابط قائمة الأسعار', 'Price list link text']] as $field => $labels)
                            <label class="form-label mt-2">{{ $labels[app()->getLocale() === 'ar' ? 0 : 1] }} ({{ $locale === 'ar' ? 'العربية' : 'English' }})</label>
                            <input class="form-control {{ $field === 'title' ? 'page-faq-question' : '' }}" data-field="{{ $field }}" data-locale="{{ $locale }}" maxlength="255" value="{{ $translation?->{$field} ?: $fallback[$loop->index] }}">
                        @endforeach
                    </div>
                @endforeach
            </div>
            @if (($pricingCopy && auth()->user()?->can('dashboard.sections.edit')) || (!$pricingCopy && auth()->user()?->can('dashboard.sections.create')))
                <button type="button" class="btn btn-primary page-faq-save mt-3">{{ app()->getLocale() === 'ar' ? 'حفظ نصوص الأسعار' : 'Save pricing text' }}</button>
            @endif
            <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
        </details>
    </div>
</section>
