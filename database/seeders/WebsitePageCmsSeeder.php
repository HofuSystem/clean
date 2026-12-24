<?php

namespace Database\Seeders;

use App\Http\Controllers\PageController;
use App\Support\ServiceCardDefaults;
use App\Support\WebsiteRiyadhDistricts;
use App\Support\WebsiteServicePages;
use App\Support\GiftContentDefaults;
use App\Support\HomeCardDefaults;
use App\Support\B2BSectorDefaults;
use Core\Pages\Models\Page;
use Core\Pages\Models\Section;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the website pages and section slots used by the public landing pages.
 * Safe to run repeatedly: existing translations and media are left untouched.
 */
class WebsitePageCmsSeeder extends Seeder
{
    public function run(): void
    {
        $home = $this->page('home', 'Home', 'الرئيسية', 'Clean Station | Laundry & Cleaning Services', 'كلين ستيشن | خدمات الغسيل والعناية');
        $gifts = $this->page('gifts', 'Flowers & Gifts', 'الورود والهدايا', 'Flower & Gift Delivery in Riyadh | Clean Station', 'توصيل الورود والهدايا في الرياض | كلين ستيشن');

        $pricing = $this->page('pricing', 'Pricing', 'الأسعار', 'Laundry & Dry Cleaning Prices | Clean Station', 'أسعار الغسيل والتنظيف الجاف | كلين ستيشن');
        $coverage = $this->page('coverage', 'Coverage', 'التغطية', 'Coverage & Active Districts | Clean Station', 'تغطية الأحياء والمدن | كلين ستيشن');
        $services = $this->page('services', 'Our Services', 'خدماتنا', 'Laundry Pickup and Delivery in Riyadh | Clean Station', 'مغسلة ملابس في الرياض مع استلام وتوصيل | كلين ستيشن');

        // Service pages start with empty descriptions so their existing public
        // descriptions remain in place until an editor supplies a replacement.
        foreach ([
            ['wash-and-iron', 'Professional Wash & Iron Laundry Services', 'غسيل وكي الملابس باحترافية'],
            ['dry-cleaning', 'Expert Dry Cleaning & Garment Care', 'التنظيف الجاف ودراي كلين احترافي'],
            ['carpet-upholstery-cleaning', 'Deep Carpet & Upholstery Cleaning', 'تنظيف وتعقيم السجاد والمفروشات بالبخار'],
            ['shoe-care', 'Premium Footwear Cleaning & Care', 'تنظيف والعناية الفائقة بالأحذية'],
        ] as [$slug, $en, $ar]) {
            DB::transaction(function () use ($slug, $en, $ar) {
                $service = Page::firstOrCreate(['slug' => $slug], ['image' => 'newWeb/logo.svg', 'is_active' => true]);
                foreach (['en' => $en, 'ar' => $ar] as $locale => $headline) {
                    if (!$service->translate($locale)) {
                        $service->translations()->create(['locale' => $locale, 'title' => $headline, 'description' => null]);
                    }
                }
                if (Schema::hasColumn('pages', 'service_content_managed') && !$service->service_content_managed) {
                    $this->serviceSections($service, PageController::serviceDefaults()[$slug]);
                    $service->service_content_managed = true;
                    $service->save();
                }
            });
        }

        $this->seedAdditionalServicePages();
        $this->seedDistrictPages();

        $this->sections($pricing, [
            'pricing' => ['Pricing List', 'قائمة الأسعار', 'Browse current laundry, ironing, dry cleaning and carpet care prices.', 'تعرّف على أسعار الغسيل والكي والتنظيف الجاف والعناية بالسجاد.'],
            'pricing-policy-copy' => ['Order & Delivery Policy:', 'سياسة الطلب والتوصيل:', '', ''],
            'pricing-slots-copy' => ['Pickup & Delivery Periods', 'فترات الاستلام والتوصيل', '', ''],
            'pricing-carpet-copy' => ['Carpets & Rugs Price Calculator', 'حاسبة تسعير السجاد والموكيت', '', ''],
            'pricing-extra-bag-copy' => ['Extra items beyond bag capacity:', 'قطع إضافية فوق سعة الحقيبة:', '', ''],
        ]);
        if (Schema::hasColumn('pages', 'pricing_slots_managed') && !$pricing->pricing_slots_managed) {
            DB::transaction(function () use ($pricing): void {
                if (!$pricing->sections()->where('template', 'pricing-slot-item')->exists()) {
                    foreach ([
                        ['10:00 ص – 11:59 ص', '10:00 AM – 11:59 AM'],
                        ['12:00 م – 03:00 م', '12:00 PM – 03:00 PM'],
                        ['03:00 م – 06:00 م', '03:00 PM – 06:00 PM'],
                        ['06:00 م – 09:00 م', '06:00 PM – 09:00 PM'],
                        ['09:00 م – 11:59 م', '09:00 PM – 11:59 PM'],
                    ] as [$ar, $en]) {
                        $section = $pricing->sections()->create(['template' => 'pricing-slot-item', 'order' => ($pricing->sections()->max('order') ?? 0) + 1]);
                        foreach (['ar' => $ar, 'en' => $en] as $locale => $title) {
                            $section->translations()->create(compact('locale', 'title'));
                        }
                    }
                }
                $pricing->pricing_slots_managed = true;
                $pricing->save();
            });
        }
        if (Schema::hasColumn('pages', 'pricing_highlights_managed') && Schema::hasColumn('sections', 'icon_class') && !$pricing->pricing_highlights_managed) {
            DB::transaction(function () use ($pricing): void {
                if (!$pricing->sections()->where('template', 'pricing-highlight-item')->exists()) {
                    foreach ([
                        ['استلام وتوصيل مجاني', 'Free Pickup & Delivery', 'للطلبات :free_delivery ر.س وفوق وعروض مستمرة', 'For orders :free_delivery SAR+ and ongoing deals', 'fa-solid fa-truck-fast'],
                        ['الملابس :clothes_duration', 'Clothes in :clothes_duration', 'غسيل وكي، كوي فقط، أو غسيل جاف', 'Wash & iron, iron only, or dry clean', 'fa-solid fa-stopwatch'],
                        ['غسيل منفصل 100%', '100% Separate Washing', 'كل طلب يغسل في غسالة مستقلة', 'Each order washed in dedicated machine', 'fa-solid fa-shield-halved'],
                    ] as [$ar, $en, $arDescription, $enDescription, $icon]) {
                        $section = $pricing->sections()->create(['template' => 'pricing-highlight-item', 'icon_class' => $icon, 'order' => ($pricing->sections()->max('order') ?? 0) + 1]);
                        foreach (['ar' => [$ar, $arDescription], 'en' => [$en, $enDescription]] as $locale => [$title, $description]) {
                            $section->translations()->create(compact('locale', 'title', 'description'));
                        }
                    }
                }
                $pricing->pricing_highlights_managed = true;
                $pricing->save();
            });
        }
        $coverageSections = [
            'coverage' => ['Districts & Cities Coverage', 'تغطية الأحياء والمدن', 'Serving :count active districts across Riyadh and Al-Mubarraz with door-to-door delivery.', 'نخدمك في :count حياً نشطاً في الرياض والمبرز مع خدمة الاستلام والتوصيل.'],
            'coverage-soon' => ['Coming soon to Jeddah & Dammam!', 'قريباً في جدة والدمام!', '', ''],
            'coverage-soon-tab' => ['Coming Soon (Jeddah & Dammam)', 'قريباً (جدة والدمام)', '', ''],
            'coverage-not-found' => ["Didn't find your district listed?", 'مالقيت حيّك مسجل بالقائمة؟', '', ''],
            'coverage-bottom-copy' => ['All districts in Riyadh and Al-Mubarraz are fully covered', 'كل أحياء الرياض والمبرز مغطاة بالكامل', '', ''],
        ];
        $this->sections($coverage, $coverageSections);
        if ($riyadh = Page::where('slug', 'riyadh')->first()) {
            $this->sections($riyadh, array_diff_key($coverageSections, ['coverage' => true]));
        }
        if (Schema::hasColumn('pages', 'coverage_highlights_managed') && Schema::hasColumn('sections', 'icon_class')) {
            foreach (array_filter([$coverage, $riyadh ?? null]) as $coverageRecord) {
                if ($coverageRecord->coverage_highlights_managed) continue;
                DB::transaction(function () use ($coverageRecord): void {
                    if (!$coverageRecord->sections()->where('template', 'coverage-highlight-item')->exists()) {
                        foreach ([
                            ['استلام وتوصيل مجاني', 'Free Pickup & Delivery', 'للطلبات بـ :free_delivery ر.س وفوق وعروض مستمرة', 'For orders :free_delivery SAR+ and ongoing deals', 'fa-solid fa-truck-fast'],
                            ['الملابس :clothes_duration', 'Clothes in :clothes_duration', 'استلام سريع وتسليم بالوقت المحدد', 'Fast pickup & on-time delivery', 'fa-solid fa-stopwatch'],
                            ['فترات الاستلام والتوصيل', 'Pickup & Delivery Periods', ':pickup_window', ':pickup_window', 'fa-solid fa-calendar-days'],
                        ] as [$ar, $en, $arDescription, $enDescription, $icon]) {
                            $section = $coverageRecord->sections()->create(['template' => 'coverage-highlight-item', 'icon_class' => $icon, 'order' => ($coverageRecord->sections()->max('order') ?? 0) + 1]);
                            foreach (['ar' => [$ar, $arDescription], 'en' => [$en, $enDescription]] as $locale => [$title, $description]) {
                                $section->translations()->create(compact('locale', 'title', 'description'));
                            }
                        }
                    }
                    $coverageRecord->coverage_highlights_managed = true;
                    $coverageRecord->save();
                });
            }
        }
        if ($b2b = Page::where('slug', 'b2b')->first()) {
            if (Schema::hasColumn('features', 'sector_bullets_managed') && Schema::hasColumn('feature_translations', 'bullets_text')) {
                DB::transaction(function (): void {
                    foreach (\Core\Pages\Models\Feature::with('translations')->where('section', 'b2b')->where('sector_bullets_managed', false)->get() as $feature) {
                        foreach ($feature->translations as $translation) {
                            if ($translation->bullets_text === null && in_array($translation->locale, ['ar', 'en'], true)) {
                                DB::table('feature_translations')->where('id', $translation->id)->update([
                                    'bullets_text' => implode("\n", B2BSectorDefaults::bullets($feature->id, $translation->locale)),
                                ]);
                            }
                        }
                        DB::table('features')->where('id', $feature->id)->update(['sector_bullets_managed' => true]);
                    }
                });
            }
            $this->sections($b2b, [
                'b2b-lms-copy' => ['Integrated Laundry Management System', 'نظام إدارة مركزي متكامل (LMS)', '', ''],
                'b2b-host-copy' => ['Tailored Services for Vacation & Airbnb Hosts', 'خدمات مخصصة لمضيفي الشقق والعطلات (Gathern & Airbnb)', '', ''],
                'b2b-host-demo-copy' => ['Super Host Partner', 'شريك ضيافة مميز', '', ''],
                'b2b-demo-copy' => ['Recent Laundry Batches', 'أحدث دفعات الغسيل المستلمة', '', ''],
            ]);
            if (Schema::hasColumn('pages', 'b2b_contract_content_managed') && !$b2b->b2b_contract_content_managed) {
                DB::transaction(function () use ($b2b): void {
                    if (!$b2b->sections()->where('template', 'b2b-contract-item')->exists()) {
                        foreach ([
                            ['رد سريع خلال ساعتين عمل', 'Response within 2h'],
                            ['غسيل تجريبي لتقييم الجودة', 'Free sample wash test'],
                            ['عقود رسمية واتفاقيات SLA', 'Official SLA contracts'],
                        ] as [$ar, $en]) {
                            $section = $b2b->sections()->create(['template' => 'b2b-contract-item', 'order' => ($b2b->sections()->max('order') ?? 0) + 1]);
                            foreach (['ar' => $ar, 'en' => $en] as $locale => $title) {
                                $section->translations()->create(compact('locale', 'title'));
                            }
                        }
                    }
                    $b2b->b2b_contract_content_managed = true;
                    $b2b->save();
                });
            }
            if (Schema::hasColumn('pages', 'b2b_lms_features_managed') && Schema::hasColumn('sections', 'icon_class') && !$b2b->b2b_lms_features_managed) {
                DB::transaction(function () use ($b2b): void {
                    if (!$b2b->sections()->where('template', 'b2b-lms-feature-item')->exists()) {
                        foreach ([
                            ['إدارة الفروع المركزية', 'Centralized Branch Management', 'تحكم بجميع فروعك، الموظفين، وسياسات التسعير من شاشة واحدة.', 'Control branches, staff, and pricing from one screen.', 'fa-solid fa-building'],
                            ['منع الهدر والدقة المالية', 'Financial Accuracy & Waste Control', 'تقارير استهلاك تفصيلية تكشف الهدر، مع فواتير ضريبية متطابقة 100%.', 'Detailed reports detecting waste with 100% accurate invoices.', 'fa-solid fa-file-invoice'],
                        ] as [$ar, $en, $arDescription, $enDescription, $icon]) {
                            $section = $b2b->sections()->create(['template' => 'b2b-lms-feature-item', 'icon_class' => $icon, 'order' => ($b2b->sections()->max('order') ?? 0) + 1]);
                            foreach (['ar' => [$ar, $arDescription], 'en' => [$en, $enDescription]] as $locale => [$title, $description]) {
                                $section->translations()->create(compact('locale', 'title', 'description'));
                            }
                        }
                    }
                    $b2b->b2b_lms_features_managed = true;
                    $b2b->save();
                });
            }
            if (Schema::hasColumn('pages', 'b2b_demo_managed') && !$b2b->b2b_demo_managed) {
                DB::transaction(function () use ($b2b): void {
                    $existing = $b2b->sections()->whereIn('template', ['b2b-demo-metric', 'b2b-demo-batch'])->pluck('template')->unique()->all();
                    foreach ([
                        ['b2b-demo-metric', ['إجمالي القطع (الشهر)', '18,450', '↑ 14% نمو تشغيلي'], ['Monthly Items', '18,450', '↑ 14% growth']],
                        ['b2b-demo-metric', ['الشحنات النشطة', '3 دفعات', 'قيد التوصيل اليوم'], ['Active Batches', '3 Batches', 'En route today']],
                        ['b2b-demo-metric', ['التزام SLA', '99.8%', 'تسليم بالوقت'], ['SLA Compliance', '99.8%', 'On-time rate']],
                        ['b2b-demo-batch', ['#B2B-4081', 'تم التسليم', 'بياضات وأغطية فندقية (420 قطعة)'], ['#B2B-4081', 'Delivered', 'Hotel Linens (420 pcs)']],
                        ['b2b-demo-batch', ['#B2B-4088', 'في الطريق للتسليم', 'مناشف مراكز سبا (280 قطعة)'], ['#B2B-4088', 'Out for Delivery', 'Spa Towels (280 pcs)']],
                        ['b2b-demo-batch', ['#B2B-4093', 'جاري التعقيم والمعالجة', 'أزياء طبية وأرواب (195 قطعة)'], ['#B2B-4093', 'Sterilizing', 'Medical Scrubs (195 pcs)']],
                    ] as [$template, $ar, $en]) {
                        if (in_array($template, $existing, true)) continue;
                        $section = $b2b->sections()->create(['template' => $template, 'order' => ($b2b->sections()->max('order') ?? 0) + 1]);
                        foreach (['ar' => $ar, 'en' => $en] as $locale => [$title, $smallTitle, $description]) {
                            $section->translations()->create(['locale' => $locale, 'title' => $title, 'small_title' => $smallTitle, 'description' => $description]);
                        }
                    }
                    $b2b->b2b_demo_managed = true;
                    $b2b->save();
                });
            }
            if (Schema::hasColumn('pages', 'b2b_host_features_managed') && Schema::hasColumn('sections', 'icon_class') && !$b2b->b2b_host_features_managed) {
                DB::transaction(function () use ($b2b): void {
                    if (!$b2b->sections()->where('template', 'b2b-host-feature-item')->exists()) {
                        foreach ([
                            ['5.0 تقييم فندقي', '5.0 Rating', 'ارفع تقييم مكانك', 'Boost Ratings', 'fa-solid fa-star'],
                            ['عمولة نقدية', 'Host Commission', 'اربح عمولة من كل طلب', 'Earn Commission', 'fa-solid fa-percent'],
                        ] as [$ar, $en, $arDescription, $enDescription, $icon]) {
                            $section = $b2b->sections()->create(['template' => 'b2b-host-feature-item', 'icon_class' => $icon, 'order' => ($b2b->sections()->max('order') ?? 0) + 1]);
                            foreach (['ar' => [$ar, $arDescription], 'en' => [$en, $enDescription]] as $locale => [$title, $description]) {
                                $section->translations()->create(compact('locale', 'title', 'description'));
                            }
                        }
                    }
                    $b2b->b2b_host_features_managed = true;
                    $b2b->save();
                });
            }
        }

        $this->sections($services, [
            'services' => ['Laundry pickup and delivery in Riyadh', 'غسيل وكوي الملابس مع الاستلام والتوصيل في الرياض', 'Clean Station picks up your clothes at your door and returns them washed and ironed. Enter your address in the app to choose pickup and delivery times available in your neighbourhood.', 'تستلم كلين ستيشن ملابسك من باب البيت وتعيدها بعد الغسيل والكي. حدّد عنوانك في التطبيق واختر موعدي الاستلام والتوصيل من المواعيد المتاحة في حيّك.'],
        ]);
        if (Schema::hasColumn('pages', 'service_content_managed') && Schema::hasColumn('sections', 'link_url') && !$services->service_content_managed) {
            DB::transaction(function () use ($services) {
                if (!$services->sections()->where('template', 'service-card')->exists()) {
                    foreach (ServiceCardDefaults::all() as [$link, $icon, $ar, $en]) {
                        $card = $services->sections()->create([
                            'template' => 'service-card', 'link_url' => $link, 'icon_class' => $icon,
                            'order' => ($services->sections()->max('order') ?? 0) + 1,
                        ]);
                        foreach (['ar' => $ar, 'en' => $en] as $locale => [$title, $badge, $description, $linkText]) {
                            $card->translations()->create(['locale' => $locale, 'title' => $title, 'small_title' => $badge, 'description' => $description, 'link_text' => $linkText]);
                        }
                    }
                }
                $services->service_content_managed = true;
                $services->save();
            });
        }

        $this->sections($home, [
            'hero' => ['Your laundry, smarter and cleaner', 'غسيلك أذكى وأنظف', 'Order laundry care with pickup and delivery at a time that suits you.', 'اطلب خدمات العناية بملابسك مع الاستلام والتوصيل في الوقت الذي يناسبك.'],
            'order-modes' => ['Two ways to order in the app', 'طريقتان للطلب من التطبيق', '', ''],
            'pricing' => ['Value laundry bags', 'الحقائب الاقتصادية', '', ''],
            'why-us' => ['Why Clean Station?', 'لماذا كلين ستيشن؟', '', ''],
            'services' => ['Complete care journey', 'رحلة العناية المتكاملة', '', ''],
            'app-features' => ['Everything from your phone', 'كل شيء من جوالك', '', ''],
            'testimonials' => ['What our customers say', 'ماذا يقول عملاؤنا؟', '', ''],
            'faq' => ['Before you order', 'قبل أن تطلب', '', ''],
            'home-mobile-cta' => ['Fastest Laundry App in Riyadh', 'أسرع تطبيق غسيل بالرياض', '', ''],
        ]);
        if ($home->wasRecentlyCreated && Schema::hasColumn('section_translations', 'steps_text')) {
            \App\Support\InitializeHomepageCopy::run($home->id);
        }
        if (Schema::hasColumn('pages', 'home_content_managed') && !$home->home_content_managed) {
            DB::transaction(function () use ($home): void {
                if (!$home->sections()->where('template', 'home-journey-item')->exists()) {
                    foreach ([
                        ['الطلب الذكي', 'Smart order', 'حدد الموقع ووقت الاستلام والتسليم من التطبيق', 'Set location and pickup & delivery times from the app'],
                        ['جهّز غسيلك', 'Prepare laundry', 'سلّمه للمندوب بيدك، أو علّقه على الباب لو تفضّل', 'Hand it to the driver or hang it on the door if you prefer'],
                        ['الاستلام', 'Pickup', 'مندوبنا الرسمي يستلم في الوقت اللي حددته', 'Our official driver collects it at the time you chose'],
                        ['الغسيل والمعالجة', 'Washing & treatment', 'غسيل منفصل 100%، وطلب كل عميل يُغسل لحاله', "100% separate washing, every customer's order on its own"],
                        ['الكوي والفرز', 'Ironing & sorting', 'كي بالبخار، وفحص الجودة، وتغليف مرتب', 'Steam ironing, quality check and neat packaging'],
                        ['ترجع لك', 'Back to you', 'في الوقت اللي اخترته، بيدك أو معلّقة على الباب', 'At the time you chose, in person or hung on your door'],
                    ] as [$ar, $en, $arDescription, $enDescription]) {
                        $section = $home->sections()->create([
                            'template' => 'home-journey-item', 'order' => ($home->sections()->max('order') ?? 0) + 1,
                        ]);
                        foreach (['ar' => [$ar, $arDescription], 'en' => [$en, $enDescription]] as $locale => [$title, $description]) {
                            $section->translations()->create(compact('locale', 'title', 'description'));
                        }
                    }
                }
                $home->home_content_managed = true;
                $home->save();
            });
        }
        if (Schema::hasColumn('pages', 'home_cards_managed') && Schema::hasColumn('sections', 'icon_class') && !$home->home_cards_managed) {
            DB::transaction(function () use ($home): void {
                $existing = $home->sections()->whereIn('template', ['home-why-item', 'home-app-item'])->pluck('template')->unique()->all();
                foreach (HomeCardDefaults::all() as [$template, $ar, $en, $arDescription, $enDescription, $arChips, $enChips, $icon]) {
                    if (in_array($template, $existing, true)) continue;
                    $section = $home->sections()->create([
                        'template' => $template, 'icon_class' => $icon, 'order' => ($home->sections()->max('order') ?? 0) + 1,
                    ]);
                    foreach (['ar' => [$ar, $arDescription, $arChips], 'en' => [$en, $enDescription, $enChips]] as $locale => [$title, $description, $smallTitle]) {
                        $section->translations()->create(['locale' => $locale, 'title' => $title, 'description' => $description, 'small_title' => $smallTitle]);
                    }
                }
                $home->home_cards_managed = true;
                $home->save();
            });
        }
        if (Schema::hasColumn('pages', 'home_orders_managed') && Schema::hasColumn('section_translations', 'steps_text') && !$home->home_orders_managed) {
            DB::transaction(function () use ($home): void {
                if (!$home->sections()->where('template', 'home-order-item')->exists()) {
                    foreach ([
                        [
                            'ar' => ['طلب سريع', 'بنقرة واحدة', 'حدد الموقع والوقت فقط، ونعدّ القطع ونحسبها بنفس أسعار القائمة', 'مناسب لو مستعجل أو الكمية كبيرة', 'الموقع|الوقت|التأكيد'],
                            'en' => ['Quick order', 'One tap', 'Set your location and time, and we count and price your items at list prices', "Ideal when you're in a hurry or have lots of items", 'Location|Time|Confirm'],
                        ],
                        [
                            'ar' => ['طلب مفصل', 'تشوف الإجمالي مقدماً', 'اختر قطعك وشوف الإجمالي قبل ما تطلب', 'مناسب لو تبي تضبط ميزانيتك', 'اختر القطع|الموقع|الوقت'],
                            'en' => ['Detailed order', 'See the total upfront', 'Pick your items and see the total before you order', 'Ideal if you want to manage your budget', 'Pick items|Location|Time'],
                        ],
                    ] as $translations) {
                        $section = $home->sections()->create(['template' => 'home-order-item', 'order' => ($home->sections()->max('order') ?? 0) + 1]);
                        foreach ($translations as $locale => [$title, $smallTitle, $description, $fit, $steps]) {
                            $section->translations()->create(['locale' => $locale, 'title' => $title, 'small_title' => $smallTitle, 'description' => $description, 'link_text' => $fit, 'steps_text' => $steps]);
                        }
                    }
                }
                $home->home_orders_managed = true;
                $home->save();
            });
        }
        if (Schema::hasColumn('pages', 'home_stats_managed') && !$home->home_stats_managed) {
            DB::transaction(function () use ($home): void {
                if (!$home->sections()->whereIn('template', ['home-stat-item', 'home-duration-stat'])->exists()) {
                    foreach ([
                        ['home-stat-item', 'تحميل للتطبيق', 'App downloads', '+15 ألف', '15K+'],
                        ['home-duration-stat', 'أغلب مواعيد التسليم', 'Most delivery slots', '', ''],
                        ['home-stat-item', 'خدمة عملاء', 'Customer service', '24/7', '24/7'],
                        ['home-stat-item', 'غسيل منفصل', 'Separate washing', '100%', '100%'],
                    ] as [$template, $ar, $en, $arValue, $enValue]) {
                        $section = $home->sections()->create(['template' => $template, 'order' => ($home->sections()->max('order') ?? 0) + 1]);
                        foreach (['ar' => [$ar, $arValue], 'en' => [$en, $enValue]] as $locale => [$title, $value]) {
                            $section->translations()->create(['locale' => $locale, 'title' => $title, 'small_title' => $value]);
                        }
                    }
                }
                $home->home_stats_managed = true;
                $home->save();
            });
        }
        if (Schema::hasColumn('pages', 'home_hero_content_managed') && !$home->home_hero_content_managed) {
            DB::transaction(function () use ($home): void {
                $existing = $home->sections()->whereIn('template', ['home-hero-stat', 'home-hero-fact'])->pluck('template')->unique()->all();
                foreach ([
                    ['home-hero-stat', ['تحميل للتطبيق', '+15 ألف'], ['App downloads', '15K+']],
                    ['home-hero-stat', ['خدمة عملاء', '24/7'], ['Customer service', '24/7']],
                    ['home-hero-stat', ['استلام وتسليم في الموعد', '98%'], ['On-time pickup & delivery', '98%']],
                    ['home-hero-stat', ['نسبة الشكاوى', '0.05%'], ['Complaint rate', '0.05%']],
                    ['home-hero-stat', ['قطع ناقصة أو زائدة', '0.00%'], ['Missing or extra items', '0.00%']],
                    ['home-hero-fact', ['تختار وقت الاستلام والتسليم', ''], ['You choose pickup and delivery times', '']],
                    ['home-hero-fact', ['أسعار واضحة قبل الطلب', ''], ['Clear prices before you order', '']],
                    ['home-hero-fact', ['طلب كل عميل يُغسل لحاله', ''], ["Every customer's order washed separately", '']],
                    ['home-hero-fact', ['توصيل مجاني للطلبات بـ:free_delivery ريال وما فوق', ''], ['Free delivery on orders of SAR :free_delivery and above', '']],
                ] as [$template, $ar, $en]) {
                    if (in_array($template, $existing, true)) continue;
                    $section = $home->sections()->create(['template' => $template, 'order' => ($home->sections()->max('order') ?? 0) + 1]);
                    foreach (['ar' => $ar, 'en' => $en] as $locale => [$title, $smallTitle]) {
                        $section->translations()->create(['locale' => $locale, 'title' => $title, 'small_title' => $smallTitle]);
                    }
                }
                $home->home_hero_content_managed = true;
                $home->save();
            });
        }

        if (Schema::hasColumn('pages', 'home_faq_managed') && !$home->home_faq_managed) {
            DB::transaction(function () use ($home): void {
                if (!$home->sections()->where('template', 'home-faq-item')->exists()) {
                    foreach ([
                        [['كيف أطلب؟', 'الطلب من تطبيق كلين ستيشن فقط: طلب سريع بنقرة واحدة تحدد فيه الموقع والوقت، أو طلب مفصل بالقطعة، أو حقيبة اقتصادية توفّر عليك'], ['How do I order?', 'Orders are placed in the Clean Station app only: a one-tap quick order where you set your location and time, a detailed order by item, or a value laundry bag that saves you more']],
                        [['متى يرجع غسيلي؟', 'حسب الوقت اللي تختاره في التطبيق للاستلام والتسليم، ونجيك في وقتك، وأغلب المواعيد المتاحة :clothes_duration'], ['When will my laundry come back?', 'At the pickup and delivery times you choose in the app, and we come on your schedule, with most available slots within :clothes_duration']],
                        [['هل يختلف السعر بين الطلب السريع والمفصل؟', 'لا، نفس الأسعار المعلنة في التطبيق، والطلب السريع يُحسب بنفس أسعار القطع'], ['Do quick and detailed orders cost the same?', 'Yes, both use the same prices listed in the app, and quick orders are charged at the same item prices']],
                        [['متى يكون التوصيل مجاني؟', 'للطلبات بـ:free_delivery ريال وما فوق'], ['When is delivery free?', 'On orders of SAR :free_delivery and above']],
                        [['لازم أكون موجود وقت الاستلام؟', 'لا، تقدر تسلّم المندوب بنفسك، أو تعلّق الكيس على الباب ويستلمه بدون ما يزعجك'], ['Do I need to be home for pickup?', "No, you can hand the bag to the driver, or hang it on your door and we'll collect it without disturbing you"]],
                        [['أقدر أطلب عن طريق الواتساب؟', 'لا، الطلب من التطبيق فقط، والواتساب للتواصل مع خدمة العملاء وللملاحظات والاستفسارات'], ['Can I order on WhatsApp?', 'No, orders are placed in the app only, and WhatsApp is for customer service, feedback and enquiries']],
                    ] as [$ar, $en]) {
                        $section = $home->sections()->create(['template' => 'home-faq-item', 'order' => ($home->sections()->max('order') ?? 0) + 1]);
                        foreach (['ar' => $ar, 'en' => $en] as $locale => [$title, $description]) {
                            $section->translations()->create(compact('locale', 'title', 'description'));
                        }
                    }
                }
                $home->home_faq_managed = true;
                $home->save();
            });
        }

        $giftSections = [
            'gifts-hero' => ['Flowers and gifts, delivered with care', 'ورود وهدايا تصل بعناية', 'Choose a bouquet or vase and schedule delivery in the app.', 'اختر باقة ورود أو فازة وحدد موعد التوصيل من التطبيق.'],
            'gifts-collections' => ['Our collection', 'تشكيلتنا', 'Explore bouquets and elegant flower vases.', 'تعرّف على باقات الورود والفازات الأنيقة.'],
            'gifts-occasions' => ['For every occasion', 'لكل مناسبة', '', ''],
            'gifts-benefits' => ['Gift it your way', 'أهدِ بالطريقة التي تناسبك', '', ''],
            'gifts-steps' => ['Your gift in four steps', 'هديتك بأربع خطوات', '', ''],
            'gifts-faq' => ['Before you order', 'قبل أن تطلب', '', ''],
            'gifts-cta' => ['Surprise someone with an elegant gift', 'فاجئ من تحب بهدية أنيقة', 'Order from the Gifts section in the app.', 'اطلب من قسم الهدايا في التطبيق.'],
        ];
        if (!Schema::hasColumn('pages', 'gift_collections_managed') || !$gifts->gift_collections_managed) {
            $giftSections['gifts-collection-bouquet'] = ['Flower bouquets', 'باقات الورود', 'Arrangements of the finest roses, made with love to share your feelings', 'تنسيقات من أجود الورود، مصممة بحب لتنقل مشاعرك', 'Natural and charming', 'طبيعية وساحرة'];
            $giftSections['gifts-collection-vase'] = ['Luxury flower vases', 'فازات ورد فاخرة', 'Carefully designed vases that pair beautiful roses with elegant presentation', 'فازات مصممة بعناية تجمع بين سحر الورود وأناقة التقديم', 'Lasting elegance', 'أناقة تدوم'];
        }
        $this->sections($gifts, $giftSections);
        if (Schema::hasColumn('pages', 'gift_collections_managed') && !$gifts->gift_collections_managed) {
            DB::transaction(function () use ($gifts): void {
                $gallery = $gifts->sections()->where('template', 'gifts-collections')->value('images');
                $images = array_values(array_filter(array_map('trim', explode(',', (string) $gallery))));
                foreach (['gifts-collection-bouquet', 'gifts-collection-vase'] as $index => $template) {
                    $card = $gifts->sections()->where('template', $template)->first();
                    if ($card && empty($card->images) && !empty($images[$index]) && !preg_match('~^https?://~i', $images[$index])) {
                        DB::table('sections')->where('id', $card->id)->update(['images' => $images[$index]]);
                    }
                }
                $gifts->gift_collections_managed = true;
                $gifts->save();
            });
        }
        if (Schema::hasColumn('pages', 'gift_content_managed') && !$gifts->gift_content_managed) {
            DB::transaction(function () use ($gifts): void {
                foreach (GiftContentDefaults::all() as $template => $items) {
                    if ($gifts->sections()->where('template', $template)->exists()) continue;
                    foreach ($items as $item) {
                        $section = $gifts->sections()->create([
                            'template' => $template,
                            'order' => ($gifts->sections()->max('order') ?? 0) + 1,
                        ]);
                        foreach (['ar' => 0, 'en' => 1] as $locale => $index) {
                            $section->translations()->create([
                                'locale' => $locale, 'title' => $item[$index],
                                'description' => $item[$index + 2] ?? null,
                            ]);
                        }
                    }
                }
                $gifts->gift_content_managed = true;
                $gifts->save();
            });
        }
        if (Schema::hasColumn('pages', 'gift_features_managed') && Schema::hasColumn('sections', 'icon_class') && !$gifts->gift_features_managed) {
            DB::transaction(function () use ($gifts): void {
                $existing = $gifts->sections()->whereIn('template', ['gift-benefit-item', 'gift-delivery-item', 'gift-slot-item'])->pluck('template')->unique()->all();
                foreach (GiftContentDefaults::features() as [$template, $ar, $en, $arDescription, $enDescription, $icon]) {
                    if (in_array($template, $existing, true)) continue;
                    $section = $gifts->sections()->create([
                        'template' => $template, 'icon_class' => $icon,
                        'order' => ($gifts->sections()->max('order') ?? 0) + 1,
                    ]);
                    foreach (['ar' => [$ar, $arDescription], 'en' => [$en, $enDescription]] as $locale => [$title, $description]) {
                        $section->translations()->create(compact('locale', 'title', 'description'));
                    }
                }
                $gifts->gift_features_managed = true;
                $gifts->save();
            });
        }
    }

    public function seedAdditionalServicePages(): void
    {
        foreach (WebsiteServicePages::additional() as $slug => $defaults) {
            DB::transaction(fn () => Model::withoutEvents(function () use ($slug, $defaults): void {
                if (Page::withTrashed()->where('slug', $slug)->exists()) {
                    return;
                }

                $page = Page::create(['slug' => $slug, 'image' => 'newWeb/logo.svg', 'is_active' => true]);
                foreach (['ar', 'en'] as $locale) {
                    $content = $defaults[$locale];
                    $page->translations()->forceCreate([
                        'locale' => $locale,
                        'title' => $content['headline'],
                        'description' => $content['description'],
                        'meta_title' => $content['title'],
                        'meta_description' => $content['meta_description'],
                    ]);
                }
                $this->serviceSections($page, $defaults);
                $page->service_content_managed = true;
                $page->save();
            }));
        }
    }

    public function seedDistrictPages(): void
    {
        foreach (WebsiteRiyadhDistricts::content() as $district => $content) {
            $slug = 'riyadh/'.$district;
            DB::transaction(fn () => Model::withoutEvents(function () use ($slug, $content): void {
                if (Page::withTrashed()->where('slug', $slug)->exists()) {
                    return;
                }

                $page = Page::create(['slug' => $slug, 'image' => 'newWeb/logo.svg', 'is_active' => true]);
                foreach (['ar', 'en'] as $locale) {
                    $page->translations()->forceCreate(['locale' => $locale] + WebsiteRiyadhDistricts::localizedCopy($content, $locale));
                }
            }));
        }
    }

    private function serviceSections(Page $page, array $defaults): void
    {
        foreach (['service-item' => 'suitable_items', 'service-section' => 'sections', 'service-faq' => 'faqs'] as $template => $key) {
            if ($page->sections()->where('template', $template)->exists()) {
                continue;
            }
            $arItems = $defaults['ar'][$key] ?? [];
            $enItems = $defaults['en'][$key] ?? [];
            if (count($arItems) !== count($enItems)) {
                throw new \RuntimeException("Service content translations differ for {$page->slug}: {$template}");
            }
            foreach ($arItems as $index => $arItem) {
                $section = $page->sections()->create([
                    'template' => $template,
                    'order' => ($page->sections()->max('order') ?? 0) + 1,
                ]);
                foreach (['ar' => $arItem, 'en' => $enItems[$index]] as $locale => $item) {
                    $section->translations()->forceCreate([
                        'locale' => $locale,
                        'title' => is_array($item) ? ($item['q'] ?? $item['title']) : $item,
                        'description' => is_array($item) ? ($item['a'] ?? $item['description']) : null,
                    ]);
                }
            }
        }
    }

    private function page(string $slug, string $titleEn, string $titleAr, string $metaEn, string $metaAr): Page
    {
        $page = Page::firstOrCreate(
            ['slug' => $slug],
            ['image' => 'newWeb/logo.svg', 'is_active' => true]
        );

        foreach (['en' => [$titleEn, $metaEn], 'ar' => [$titleAr, $metaAr]] as $locale => [$title, $metaTitle]) {
            if (!$page->translate($locale)) {
                $page->translations()->create([
                    'locale' => $locale,
                    'title' => $title,
                    'description' => $title,
                    'meta_title' => $metaTitle,
                    'meta_description' => $title,
                ]);
            }
        }

        return $page;
    }

    private function sections(Page $page, array $definitions): void
    {
        foreach ($definitions as $template => $definition) {
            [$titleEn, $titleAr, $descriptionEn, $descriptionAr, $smallTitleEn, $smallTitleAr] = array_pad($definition, 6, null);
            $section = Section::firstOrCreate(
                ['page_id' => $page->id, 'template' => $template],
                ['order' => Section::where('page_id', $page->id)->max('order') + 1]
            );

            foreach (['en' => [$titleEn, $descriptionEn, $smallTitleEn], 'ar' => [$titleAr, $descriptionAr, $smallTitleAr]] as $locale => [$title, $description, $smallTitle]) {
                if (!$section->translate($locale)) {
                    $section->translations()->create([
                        'locale' => $locale,
                        'title' => $title,
                        'small_title' => $smallTitle,
                        'description' => $description,
                    ]);
                }
            }
        }
    }
}
