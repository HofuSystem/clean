@php
    $closing = $item->sections->firstWhere('template', 'home-closing-cta');
    $defaults = [
        'ar' => ['سلّمنا غسيلك… ويرجع لك في وقتك', 'تختار وقت الاستلام والتسليم', 'طلب كل عميل يُغسل لحاله', 'توصيل مجاني للطلبات بـ:free_delivery ريال وما فوق'],
        'en' => ['Hand us your laundry, get it back on your time', 'You choose pickup and delivery times', "Every customer's order washed separately", 'Free delivery on orders of SAR :free_delivery and above'],
    ];
@endphp
<section class="page-faq-editor mt-4" data-fields="title,small_title,description,link_text,steps_text" data-summary-field="title"
         data-static-template="home-closing-cta" data-page-id="{{ $item->id }}" data-order-key=""
         data-create-url="{{ route('dashboard.sections.create') }}" data-edit-url="{{ route('dashboard.sections.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.sections.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.sections.edit') ? '1' : '0' }}">
    <h4>{{ app()->getLocale() === 'ar' ? 'البطاقة الختامية' : 'Closing banner' }}</h4>
    <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'استخدم :free_delivery لعرض حد التوصيل المجاني من إعدادات النظام. روابط المتاجر ورقم واتساب مشتركة من إعدادات الموقع.' : 'Use :free_delivery for the configured delivery threshold. Store links and WhatsApp number come from shared site settings.' }}</p>
    <div class="page-faq-list">
        <details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $closing?->id }}" open>
            <summary class="fw-bold page-faq-summary">{{ app()->getLocale() === 'ar' ? 'نصوص البطاقة الختامية' : 'Closing banner text' }}</summary>
            <div class="row g-3 mt-1">
                @foreach ($defaults as $locale => $fallback)
                    @php $translation = $closing?->translate($locale, false); @endphp
                    @php $contactCopy = json_decode($translation?->steps_text ?? '', true); $contactCopy = is_array($contactCopy) ? $contactCopy : []; @endphp
                    <div class="col-md-6" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
                        @foreach (['title' => ['العنوان', 'Heading'], 'small_title' => ['النقطة الأولى', 'First point'], 'description' => ['النقطة الثانية', 'Second point'], 'link_text' => ['النقطة الثالثة', 'Third point']] as $field => $labels)
                            <label class="form-label mt-2">{{ $labels[app()->getLocale() === 'ar' ? 0 : 1] }} ({{ $locale === 'ar' ? 'العربية' : 'English' }})</label>
                            <input class="form-control {{ $field === 'title' ? 'page-faq-question' : '' }}" data-field="{{ $field }}" data-locale="{{ $locale }}" maxlength="255" value="{{ $closing ? $translation?->{$field} : $fallback[$loop->index] }}">
                        @endforeach
                        <label class="form-label mt-2">{{ app()->getLocale() === 'ar' ? 'نص التواصل' : 'Contact prompt' }} ({{ $locale === 'ar' ? 'العربية' : 'English' }})</label>
                        <input class="form-control" data-closing-contact="prompt" data-locale="{{ $locale }}" maxlength="255" value="{{ $closing ? ($contactCopy['prompt'] ?? '') : ($locale === 'ar' ? 'للاستفسارات والملاحظات:' : 'Questions or feedback?') }}">
                        <label class="form-label mt-2">{{ app()->getLocale() === 'ar' ? 'نص رابط واتساب' : 'WhatsApp link text' }} ({{ $locale === 'ar' ? 'العربية' : 'English' }})</label>
                        <input class="form-control" data-closing-contact="link" data-locale="{{ $locale }}" maxlength="255" value="{{ $closing ? ($contactCopy['link'] ?? '') : ($locale === 'ar' ? 'تواصل مع خدمة العملاء عبر واتساب' : 'Contact customer service on WhatsApp') }}">
                        <input type="hidden" data-field="steps_text" data-locale="{{ $locale }}" value="{{ json_encode($contactCopy, JSON_UNESCAPED_UNICODE) }}">
                    </div>
                @endforeach
            </div>
            @if (($closing && auth()->user()?->can('dashboard.sections.edit')) || (!$closing && auth()->user()?->can('dashboard.sections.create')))
                <button type="button" class="btn btn-primary page-faq-save mt-3">{{ app()->getLocale() === 'ar' ? 'حفظ البطاقة' : 'Save banner' }}</button>
            @endif
            <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
        </details>
    </div>
</section>
