<?php

namespace App\Support;

use Core\Pages\Models\Page;

class WebsiteServicePages
{
    public static function pickupLabel(string $slug, string $lang): ?string
    {
        $ar = $lang === 'ar';
        $service = match ($slug) {
            'shoe-care' => $ar ? 'تنظيف الأحذية' : 'Shoe cleaning',
            'abayas' => $ar ? 'غسيل العبايات' : 'Abaya cleaning',
            'bedding-blankets' => $ar ? 'غسيل البطانيات والمفارش' : 'Blanket and bedding cleaning',
            'carpet-upholstery-cleaning' => $ar ? 'غسيل السجاد والمفروشات' : 'Carpet and upholstery cleaning',
            'economy-bags' => $ar ? 'غسيل الملابس بالحقيبة' : 'Laundry by the bag',
            default => null,
        };

        return $service === null ? null : ($ar
            ? "$service مع الاستلام والتوصيل في الرياض"
            : "$service with pickup and delivery in Riyadh");
    }

    public static function duration(string $slug, string $lang): ?string
    {
        return match ($slug) {
            'wash-and-iron', 'dry-cleaning' => WebsiteTiming::clothes($lang),
            'carpet-upholstery-cleaning' => WebsiteTiming::carpet($lang),
            default => null,
        };
    }

    public static function faqs(?Page $page, string $lang, array $defaults, ?string $duration): array
    {
        $sections = $page?->sections->where('template', 'service-faq');
        if ($page && ($page->service_content_managed || $sections->isNotEmpty())) {
            $defaults = $sections->map(function ($section) use ($lang) {
                $copy = $section->translate($lang);

                return [
                    'q' => trim(strip_tags($copy?->title ?? '')),
                    'a' => trim(strip_tags(html_entity_decode($copy?->description ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
                ];
            })->all();
        }

        $answers = [];
        foreach ($defaults as $faq) {
            if ($duration !== null) {
                $faq['a'] = str_replace(':service_duration', $duration, $faq['a']);
            }
            if (filled($faq['q']) && filled($faq['a']) && !str_contains($faq['a'], ':service_duration')) {
                $answers[] = $faq;
            }
        }

        return $answers;
    }

    public const SLUGS = [
        'wash-and-iron', 'dry-cleaning', 'carpet-upholstery-cleaning', 'shoe-care',
        'abayas', 'economy-bags', 'bedding-blankets', 'curtains',
    ];

    public static function additional(): array
    {
        $pages = [
            'abayas' => [
                'icon' => 'fa-solid fa-shirt',
                'ar' => [
                    'name' => 'العناية بالعبايات',
                    'headline' => 'غسيل وكي العبايات في الرياض',
                    'description' => 'اختاري خدمة العناية بالعباية حسب نوع القماش وتعليمات الغسيل. يمكنك مراجعة خيارات العبايات والاستلام والتوصيل في تطبيق كلين ستيشن.',
                    'sections' => [['title' => 'العبايات المطرّزة والأقمشة الحساسة', 'description' => 'أشيري إلى التطريز أو الأحجار أو البقع عند الطلب. راجعي وصف الخدمة قبل اختيار حقيبة العبايات لمعرفة القطع التي تشملها.']],
                    'faqs' => [['q' => 'أين أجد سعر غسيل العبايات؟', 'a' => 'راجعي قائمة الأسعار على الموقع وخيارات العبايات المتاحة في التطبيق قبل تأكيد الطلب.']],
                ],
                'en' => [
                    'name' => 'Abaya Care',
                    'headline' => 'Abaya Cleaning and Pressing in Riyadh',
                    'description' => 'Choose abaya care based on the fabric and care label. Check available abaya services and pickup and delivery options in the Clean Station app.',
                    'sections' => [['title' => 'Embellished abayas and delicate fabrics', 'description' => 'Mention embroidery, beads or stains when ordering. Check the service description before choosing a bag to see which items it covers.']],
                    'faqs' => [['q' => 'Where can I check abaya cleaning prices?', 'a' => 'See the website price list and check the abaya options in the app before confirming your order.']],
                ],
            ],
            'economy-bags' => [
                'icon' => 'fa-solid fa-suitcase',
                'ar' => [
                    'name' => 'الحقائب الاقتصادية',
                    'headline' => 'الحقائب الاقتصادية للغسيل في الرياض',
                    'description' => 'اختر نوع الحقيبة وعدد القطع المطلوب. تظهر الأسعار والسعات المتاحة من قائمة الحقائب الحالية، مع سعر القطعة الإضافية عند توفره.',
                    'sections' => [['title' => 'كيف تختار الحقيبة؟', 'description' => 'اقرأ وصف الحقيبة لمعرفة نوع الخدمة والقطع التي تشملها، ثم اختر السعة التي تناسب عدد قطعك.']],
                    'faqs' => [['q' => 'ماذا لو تجاوزت سعة الحقيبة؟', 'a' => 'راجع سعر القطعة الإضافية الظاهر مع خيار السعة، وراجع تفاصيل طلبك في التطبيق قبل التأكيد.']],
                ],
                'en' => [
                    'name' => 'Economy Laundry Bags',
                    'headline' => 'Economy Laundry Bags in Riyadh',
                    'description' => 'Choose a bag type and a piece count. Available sizes and prices come from the current catalog. An extra-piece price is shown where available.',
                    'sections' => [['title' => 'How do I choose a bag?', 'description' => 'Read the bag description to see the service and eligible items, then choose a size that matches the number of pieces.']],
                    'faqs' => [['q' => 'What if I have more pieces than the bag holds?', 'a' => 'Check the extra-piece price for your selected size and review the order details in the app before confirming.']],
                ],
            ],
            'bedding-blankets' => [
                'icon' => 'fa-solid fa-bed',
                'ar' => [
                    'name' => 'البطانيات والمفارش',
                    'headline' => 'غسيل البطانيات والمفارش في الرياض',
                    'description' => 'تعرّف على خيارات العناية بالبطانيات واللحف ومفارش الأسرّة، وراجع الخدمة المناسبة لمقاس القطعة ونوعها قبل الطلب.',
                    'sections' => [['title' => 'اختيار المقاس ونوع القطعة', 'description' => 'اختر الفئة والمقاس المطابقين للقطعة. إذا كانت القطعة بحشوة خاصة أو لها تعليمات عناية محددة، اذكر ذلك مع الطلب.']],
                    'faqs' => [['q' => 'هل سعر اللحاف مثل سعر غطاء السرير؟', 'a' => 'قد يختلف السعر حسب نوع القطعة ومقاسها. راجع قائمة الأسعار أو الخيار المتاح في التطبيق.']],
                ],
                'en' => [
                    'name' => 'Bedding and Blankets',
                    'headline' => 'Bedding and Blanket Cleaning in Riyadh',
                    'description' => 'Explore care options for blankets, duvets and bedspreads. Check the service that matches the size and type of each item before ordering.',
                    'sections' => [['title' => 'Selecting the item and size', 'description' => 'Choose the matching item type and size. Mention any special filling or care instructions when placing your order.']],
                    'faqs' => [['q' => 'Are duvets and bedspreads priced the same?', 'a' => 'Pricing can vary by item type and size. Check the price list or available options in the app.']],
                ],
            ],
            'curtains' => [
                'icon' => 'fa-solid fa-house',
                'ar' => [
                    'name' => 'تنظيف الستائر',
                    'headline' => 'تنظيف الستائر في الرياض',
                    'description' => 'تختلف العناية بالستائر بحسب القماش والبطانة والتشطيب. راجع خيارات الخدمة الحالية في التطبيق قبل حجز الاستلام.',
                    'sections' => [['title' => 'قبل طلب تنظيف الستائر', 'description' => 'حدّد عدد القطع واذكر وجود بطانة أو حلقات أو تعليمات عناية خاصة. تحقّق من طريقة الاستلام المطلوبة عند اختيار الخدمة.']],
                    'faqs' => [['q' => 'هل تُغسل الستائر المبطنة بالطريقة نفسها؟', 'a' => 'تعتمد طريقة العناية المناسبة على القماش الخارجي والبطانة وتعليمات الملصق.']],
                ],
                'en' => [
                    'name' => 'Curtain Cleaning',
                    'headline' => 'Curtain Cleaning in Riyadh',
                    'description' => 'Curtain care depends on the fabric, lining and finish. Check the available service options in the app before booking pickup.',
                    'sections' => [['title' => 'Before ordering curtain cleaning', 'description' => 'Count the panels and note linings, rings or special care instructions. Check the pickup requirements when selecting the service.']],
                    'faqs' => [['q' => 'Do lined curtains need different care?', 'a' => 'The right method depends on the outer fabric, the lining and the care label.']],
                ],
            ],
        ];

        foreach ($pages as &$page) {
            foreach (['ar' => 'كلين ستيشن', 'en' => 'Clean Station'] as $locale => $brand) {
                $page[$locale]['title'] = $page[$locale]['headline'].' | '.$brand;
                $page[$locale]['meta_description'] = $page[$locale]['description'];
                $page[$locale]['tagline'] = $locale === 'ar' ? 'خدمات الغسيل والعناية' : 'Laundry and fabric care';
                $page[$locale]['suitable_items'] = [];
            }
        }

        return $pages;
    }
}
