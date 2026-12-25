<?php

namespace App\Support;

use Core\Pages\Models\Page;

class WebsiteServicePages
{
    public static function pickupLabel(string $slug, string $lang): ?string
    {
        $ar = $lang === 'ar';
        $service = match ($slug) {
            'dry-cleaning' => $ar ? 'دراي كلين للبدل والملابس الرسمية' : 'Suit dry cleaning',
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

    /** @return array{title: string, advice: string, example: string}|null */
    public static function careGuide(string $slug, string $lang): ?array
    {
        $ar = $lang === 'ar';

        return match ($slug) {
            'abayas' => [
                'title' => $ar ? 'غسيل العبايات المطرّزة في الرياض' : 'Embroidered abaya cleaning in Riyadh',
                'advice' => $ar
                    ? 'راجعي بطاقة العناية قبل اختيار الغسيل أو التنظيف الجاف. إذا كانت العباءة مزيّنة بخرز أو أحجار، حدّدي موضع الزينة وأي خيط مفكوك. إذا غابت البطاقة، اسألي عن طريقة العناية قبل تأكيد الطلب.'
                    : 'Check the care label before choosing washing or dry cleaning. Point out any loose threads and where the beadwork sits. If the label is missing, ask which method is suitable before confirming.',
                'example' => $ar ? 'على الكمّ الأيمن تطريز يدوي وخرزة مفكوكة قرب الحافة.' : 'The right cuff has hand embroidery and a loose bead near the edge.',
            ],
            'dry-cleaning' => [
                'title' => $ar ? 'دراي كلين للبدل الرسمية في الرياض' : 'Dry cleaning for formal suits in Riyadh',
                'advice' => $ar
                    ? 'راجع بطاقة العناية في الجاكيت والبنطال كلًّا على حدة، وأفرغ الجيوب قبل التسليم. إذا كنت تستعد لمناسبة، قارن موعد إعادة البدلة المتاح في التطبيق بموعد المناسبة واترك وقتًا لتجربتها.'
                    : 'Check the jacket and trouser labels separately and empty the pockets. For an upcoming event, check the return slot in the app and allow time to try the suit on.',
                'example' => $ar ? 'الجاكيت والبنطال من بدلة واحدة، وعلى ياقة الجاكيت بقعة قهوة.' : 'The jacket and trousers are a matching set. There is a coffee stain on the lapel.',
            ],
            'shoe-care' => [
                'title' => $ar ? 'تنظيف الأحذية الجلدية والشمواه في الرياض' : 'Leather and suede shoe cleaning in Riyadh',
                'advice' => $ar
                    ? 'في الأحذية الفاخرة، ميّز بين البقعة والخدش أو تغيّر لون الجلد. إذا كان هدفك إصلاح خدش أو استعادة اللون، اسأل عن إمكان ذلك قبل الطلب. تنظيف الحذاء وحده قد لا يعالج تلف السطح.'
                    : 'Check whether the mark is a stain, a scratch or fading. If you want a scuff repaired or the colour restored, ask before booking. Cleaning alone may leave surface damage visible.',
                'example' => $ar ? 'الحذاء جلد أملس ومقدّمته شمواه. توجد بقعة على الفردة اليسرى وخدش قديم على الكعب.' : 'The shoes are smooth leather with suede toes. The left shoe has a stain and an older scratch on the heel.',
            ],
            'carpet-upholstery-cleaning' => [
                'title' => $ar ? 'غسيل السجاد العجمي والحريري في الرياض' : 'Persian and silk rug cleaning in Riyadh',
                'advice' => $ar
                    ? 'قد تكون السجادة العجمية من الصوف أو الحرير أو مزيج منهما. راجع بطاقة الخامة، وسجّل الأبعاد وحالة الأطراف. استخدم حاسبة المساحة للتقدير واسأل عن ملاءمة طريقة التنظيف والسعر لقطعتك قبل الاستلام.'
                    : 'A Persian rug may be wool, silk or a blend. Check the fibre label, measure the rug and note any loose fringe. Use the calculator for an estimate and confirm the method and price for your rug before pickup.',
                'example' => $ar ? 'السجادة يدوية، وبطاقتها تذكر الصوف والحرير. توجد بقعة قرب الطرف وشراشيب مفكوكة.' : 'The label on this handwoven rug lists wool and silk. There is a stain near the edge and some loose fringe.',
            ],
            default => null,
        };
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
