@php
    $arabic = app()->getLocale() === 'ar';
    $heading = match ($settingsGroup) {
        'carpets' => $arabic ? 'إعدادات حاسبة السجاد' : 'Carpet calculator settings',
        'clothes' => $arabic ? 'مدة تسليم الملابس المعروضة' : 'Displayed clothing turnaround',
        'contact' => $arabic ? 'بيانات التواصل المشتركة' : 'Shared contact details',
        default => $arabic ? 'أوقات التوصيل المعروضة' : 'Displayed delivery hours',
    };
@endphp
<div class="border rounded p-4 my-3">
    <h4>{{ $heading }}</h4>
    @if ($canEditWebsitePageSettings ?? false)
        <p class="text-muted">{{ $arabic ? 'محفوظة في إعدادات الموقع. عدّلها هنا ثم اضغط إرسال أسفل الصفحة.' : 'Stored in website settings. Edit here, then submit the page.' }}</p>
        <div class="row g-3">
            @if ($settingsGroup === 'carpets')
                <div class="col-md-6 website-page-settings-fields" data-cms-omit="true">
                    <label for="page-carpet-price" class="form-label">{{ $arabic ? 'سعر المتر المربع للحاسبة' : 'Calculator price per square meter' }}</label>
                    <input id="page-carpet-price" type="number" min="0" max="999999" step="0.01" class="form-control" name="website_page_settings[website_carpet_price_per_meter]" value="{{ $websitePageSettings['website_carpet_price_per_meter'] ?? '' }}">
                    <small class="text-muted">{{ $arabic ? 'للحاسبة في الموقع فقط؛ لا يغيّر تسعير التطبيق. تختفي الحاسبة إذا تُرك السعر فارغًا.' : 'For the website calculator only; does not change app pricing. The calculator is hidden if the price is empty.' }}</small>
                </div>
                @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                    <div class="col-md-6 website-page-settings-fields" data-cms-omit="true">
                        <label for="page-carpet-duration-{{ $locale }}" class="form-label">{{ $arabic ? 'مدة السجاد المعروضة' : 'Displayed carpet duration' }} ({{ $language }})</label>
                        <input id="page-carpet-duration-{{ $locale }}" class="form-control" maxlength="100" name="website_page_settings[website_carpet_duration_{{ $locale }}]" value="{{ $websitePageSettings['website_carpet_duration_'.$locale] ?? '' }}">
                    </div>
                @endforeach
            @elseif ($settingsGroup === 'clothes')
                @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                    <div class="col-md-6 website-page-settings-fields" data-cms-omit="true">
                        <label for="page-clothes-duration-{{ $locale }}" class="form-label">{{ $heading }} ({{ $language }})</label>
                        <input id="page-clothes-duration-{{ $locale }}" class="form-control" maxlength="100" name="website_page_settings[website_clothes_duration_{{ $locale }}]" value="{{ $websitePageSettings['website_clothes_duration_'.$locale] ?? '' }}">
                    </div>
                @endforeach
                <small class="text-muted">{{ $arabic ? 'تُعرض هذه المدة في صفحات الموقع التي تذكر مدة تسليم الملابس.' : 'This duration is displayed on website pages that mention clothing turnaround.' }}</small>
            @elseif ($settingsGroup === 'contact')
                @foreach ([
                    'whatsapp' => [$arabic ? 'رقم واتساب' : 'WhatsApp number', 'tel', 50],
                    'email' => [$arabic ? 'البريد الإلكتروني' : 'Email address', 'email', 255],
                    'address' => [$arabic ? 'العنوان' : 'Address', 'text', 500],
                ] as $key => [$label, $type, $length])
                    <div class="col-md-6 website-page-settings-fields" data-cms-omit="true">
                        <label class="form-label" for="page-contact-{{ $key }}">{{ $label }}</label>
                        <input id="page-contact-{{ $key }}" class="form-control" type="{{ $type }}" maxlength="{{ $length }}"
                            name="website_page_settings[{{ $key }}]" value="{{ $websitePageSettings[$key] ?? '' }}">
                    </div>
                @endforeach
            @else
                @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                    <div class="col-md-6 website-page-settings-fields" data-cms-omit="true">
                        <label for="page-pickup-window-{{ $locale }}" class="form-label">{{ $arabic ? 'نطاق أوقات التوصيل' : 'Delivery hours' }} ({{ $language }})</label>
                        <input id="page-pickup-window-{{ $locale }}" class="form-control" maxlength="100" name="website_page_settings[website_pickup_window_{{ $locale }}]" value="{{ $websitePageSettings['website_pickup_window_'.$locale] ?? '' }}">
                    </div>
                @endforeach
                <small class="text-muted">{{ $arabic ? 'للعرض في صفحة التغطية فقط؛ لا يغيّر أوقات الحجز في التطبيق.' : 'Displayed on the coverage page only; does not change app booking times.' }}</small>
            @endif
        </div>
    @else
        <p class="text-muted mb-0">{{ $arabic ? 'تعديل هذه الإعدادات يتطلب صلاحية الإعدادات العامة.' : 'Editing these settings requires general settings permission.' }}</p>
    @endif
</div>
