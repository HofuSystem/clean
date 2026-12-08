<?php

namespace App\Support;

use Core\Info\Models\District;
use Core\Pages\Models\Page;

class WebsiteRiyadhDistricts
{
    public const CITY_ID = 2;
    public const NORTH_SLUGS = ['al-yasmin', 'al-malqa', 'al-narjis', 'hittin'];

    private const DISTRICTS = [
        'al-yasmin' => ['الياسمين', 'Al Yasmin', 'للعمائر ذات المداخل المتعددة، اكتب رقم المبنى واسم المدخل في عنوان الاستلام.', 'For buildings with multiple entrances, include the building number and entrance in the pickup address.'],
        'al-malqa' => ['الملقا', 'Al Malqa', 'إذا كان الاستلام من مجمّع سكني، أضف تفاصيل البوابة وأي تعليمات للدخول عند تثبيت العنوان.', 'For pickup at a residential compound, include the gate and access instructions when saving the address.'],
        'al-narjis' => ['النرجس', 'Al Narjis', 'ثبّت نقطة الاستلام على موقع المبنى، وأضف رقم الوحدة إذا كان العنوان يضم أكثر من وحدة.', 'Place the pickup pin at the building and include the unit number when several units share an address.'],
        'hittin' => ['حطين', 'Hittin', 'إذا اختلف مدخل الاستلام عن المدخل الرئيسي، اذكر نقطة اللقاء التي تناسبك في ملاحظات الطلب.', 'If the pickup entrance differs from the main entrance, include the meeting point in the order notes.'],
        'al-olaya' => ['العليا', 'Al Olaya', 'عند الاستلام من مكتب، اذكر اسم المبنى والطابق وراجع المواعيد المتاحة خلال ساعات عملك.', 'For office pickup, include the building and floor and check the available slots against your working hours.'],
        'al-quds' => ['القدس', 'Al Quds', 'عند تجهيز الطلب، افصل القطع التي تحتاج إلى خدمة مختلفة وحدّدها أثناء اختيار الخدمات.', 'When preparing your order, set aside any pieces that need different care and identify them when selecting services.'],
        'north-riyadh' => [
            'شمال الرياض', 'North Riyadh',
            'اختر حيّك من الأحياء المدرجة هنا. يمكنك مراجعة العنوان والمواعيد المتاحة في التطبيق قبل تأكيد الطلب.',
            'Choose your district from the areas listed here. Check the address and available slots in the app before confirming your order.',
        ],
    ];

    public static function content(): array
    {
        return self::DISTRICTS;
    }

    public static function available(): array
    {
        $districts = District::query()->where('city_id', self::CITY_ID)->where('status', 'active')
            ->whereHas('city', fn ($city) => $city->where('status', 'active'))
            ->with('translations')->get();
        $names = $districts->filter(fn (District $district) => filled($district->translate('en', false)?->name))
            ->map(fn (District $district) => preg_replace('/^حي\s+/u', '', trim($district->translate('ar', false)?->name ?? '')))
            ->flip();

        $published = Page::where('is_active', true)->whereIn('slug', array_map(fn ($slug) => 'riyadh/'.$slug, array_keys(self::DISTRICTS)))
            ->pluck('slug')->map(fn ($slug) => substr($slug, strlen('riyadh/')))->flip();
        $available = array_filter(
            self::DISTRICTS,
            fn (array $content, string $slug) => $published->has($slug) && $names->has($content[0]),
            ARRAY_FILTER_USE_BOTH,
        );
        if ($published->has('north-riyadh') && array_intersect(array_keys($available), self::NORTH_SLUGS)) {
            $available['north-riyadh'] = self::DISTRICTS['north-riyadh'];
        }

        return $available;
    }

    public static function localizedCopy(array $content, string $locale): array
    {
        [$ar, $en, $arCopy, $enCopy] = $content;
        $isRtl = $locale === 'ar';
        $title = $isRtl ? "استلام وتوصيل الغسيل في {$ar}" : "Laundry Pickup and Delivery in {$en}";
        $description = $isRtl ? $arCopy : $enCopy;

        return [
            'title' => $title,
            'description' => $description,
            'meta_title' => $title.' | '.($isRtl ? 'كلين ستيشن' : 'Clean Station'),
            'meta_description' => $title.'. '.$description,
        ];
    }
}
