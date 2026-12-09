<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\WebsiteBagPrices;
use App\Support\WebsiteServicePages;
use App\Support\WebsiteRiyadhDistricts;
use App\Support\WebsiteTiming;
use Carbon\Carbon;
use Core\Admin\Models\NewsLetter;
use Core\Blog\Models\Blog;
use Core\Blog\Models\BlogSlugRedirect;
use Core\Categories\Models\Category;
use Core\MediaCenter\Helpers\MediaCenterHelper;
use Core\Pages\Models\Business;
use Core\Pages\Models\Counter;
use Core\Pages\Models\Faq;
use Core\Pages\Models\Feature;
use Core\Pages\Models\Page;
use Core\Pages\Models\Reason;
use Core\Pages\Models\Testimonial;
use Core\Pages\Requests\ContactRequestsRequest;
use Core\Pages\Services\ContactRequestsService;
use Core\Services\Models\ExtraService;
use Core\Services\Models\Plan;
use Core\Services\Models\PlansFeature;
use Core\Services\Models\Service;
use Core\Services\Requests\PlaceOrderRequest;
use Core\Settings\Models\Setting;
use Core\Settings\Traits\ApiResponse;
use Core\Users\Models\User;
use Core\Products\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class PageController extends Controller
{
    use ApiResponse;
    public function __construct(protected ContactRequestsService $contactRequestsService){}
    /**
     * Display the home page content
     *
     * @return \Illuminate\Http\Response
     */
    public function home()
    {
        $lang = LaravelLocalization::getCurrentLocale() ?: app()->getLocale();
        $isRtl = $lang === 'ar';

        // 1. Home page & Hero image from backend
        $homePage = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'home')
            ->where('is_active', true)
            ->first();
        $heroSection = $homePage ? $homePage->sections->where('template', 'hero')->first() : null;
        $heroImageUrl = $heroSection ? $heroSection->image_url : null;
        $testimonials = Testimonial::query()
            ->where('is_active', true)
            ->with('translations')
            ->orderBy('id')
            ->get();

        // 4. Dynamic Products Sample (randomized on visit, limited to 5 as requested)
        $sampleProducts = $this->getDynamicSampleProducts(5);

        // 5. Free delivery threshold from backend settings
        $configuredFreeDelivery = Setting::where('key', 'free_delivery')->value('value');
        $freeDeliveryMin = is_numeric($configuredFreeDelivery) && (float) $configuredFreeDelivery >= 0
            ? (float) $configuredFreeDelivery : null;

        // 6. Settings for social media and other data
        $settings = Setting::all()->keyBy('key')->map->value;

        return view('landing.land', [
            'heroImageUrl'     => $heroImageUrl,
            'heroSection'      => $heroSection,
            'testimonials'     => $testimonials,
            ...WebsiteBagPrices::catalog(),
            'sampleProducts'   => $sampleProducts,
            'freeDeliveryMin'  => $freeDeliveryMin,
            'settings'         => $settings,
            'isRtl'            => $isRtl,
            'lang'             => $lang,
            'page'             => $homePage,
            'title'            => $homePage ? $homePage->title : ($isRtl ? 'كلين ستيشن — غسيلك... أذكى وأنظف!' : 'Clean Station — Your laundry, smarter and cleaner'),
            'metaTitle'        => $homePage ? $homePage->meta_title : ($isRtl ? 'كلين ستيشن — غسيلك... أذكى وأنظف!' : 'Clean Station — Your laundry, smarter and cleaner'),
            'metaDescription'  => $homePage ? $homePage->meta_description : null,
        ]);
    }
    /**
     * Display the home page content
     *
     * @return \Illuminate\Http\Response
     */
    public function b2b()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'b2b')->where('is_active',true)
            ->first();

       
        if (!$pageData) {
            return abort(404, 'Page not found');
        }

        return view('pages.b2b', [
            'title'           => $pageData->title,
            'description'     => $pageData->description,
            'metaTitle'       => $pageData->meta_title,
            'metaDescription' => $pageData->meta_description,
            'page'            => $pageData

        ]);
    }

    /**
     * Display the about-us page content
     *
     * @return \Illuminate\Http\Response
     */
    public function whyUs()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'why-us')->where('is_active',true)
            ->first();

        if (!$pageData) {
            return abort(404, 'Service not found');
        }
        $counters = Counter::with('translations')->get();
        $features = Feature::with('translations')->get();
        return view('pages.why-us', [
            'page'              => $pageData,
            'counters'          => $counters,
            'features'          => $features,
            'title'             => $pageData->title,
            'description'       => $pageData->description,
            'metaTitle'         => $pageData->meta_title,
            'metaDescription'   => $pageData->meta_description,
        ]);
    }

     /**
     * Display the about-us page content
     *
     * @return \Illuminate\Http\Response
     */
    public function appFeatures()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'app')->where('is_active',true)
            ->first();

        if (!$pageData) {
            return abort(404, 'Service not found');
        }

        return view('pages.app', [
            'page'              => $pageData,
            'title'             => $pageData->title,
            'description'       => $pageData->description,
            'metaTitle'         => $pageData->meta_title,
            'metaDescription'   => $pageData->meta_description,
        ]);
    }
      /**
     * Display the about-us page content
     *
     * @return \Illuminate\Http\Response
     */
    public function faq()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'faq')->where('is_active',true)
            ->first();

        if (!$pageData) {
            return abort(404, 'Service not found');
        }
 
        return view('pages.faq', [
            'page'              => $pageData,
            'title'             => $pageData->title,
            'description'       => $pageData->description,
            'metaTitle'         => $pageData->meta_title,
            'metaDescription'   => $pageData->meta_description,
        ]);
    }
    /**
     * Display the contact-us page content
     *
     * @return \Illuminate\Http\Response
     */
    public function contactUs()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'contact')->where('is_active',true)
            ->first();

        if (!$pageData) {
            return abort(404, 'Service not found');
        }
        $settings = Setting::get()->keyBy('key')->map(function($item){
            return $item->value;
        });
        $services = Category::with('translations')->where('status','active')->whereNull('parent_id')->get();
        return view('pages.contact', [
            'page'              => $pageData,
            'services'          => $services,
            'settings'          => $settings,
            'title'             => $pageData->title,
            'description'       => $pageData->description,
            'metaTitle'         => $pageData->meta_title,
            'metaDescription'   => $pageData->meta_description,
        ]);
    }
    public function contactUsRequest(ContactRequestsRequest $request)
    {
        try {
            DB::beginTransaction();
            $record             = $this->contactRequestsService->storeOrUpdate($request->validated());
            DB::commit();
            return redirect()->back()->with('success', trans('contact requests saved'));
        } catch (\Throwable $e) {     
            DB::rollback();
            report($e);
            return redirect()->back()->with('error', trans('system Error please try again later'));
        }
    }
      /**
     * Display the services page content
     *
     * @return \Illuminate\Http\Response
     */
    public function services()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'services')->where('is_active',true)
            ->first();

        if (!$pageData) {
            return abort(404, 'Service not found');
        }

        return view('pages.services', [
            'page' => $pageData,
            'title' => $pageData->title,
            'description'     => $pageData->description,
            'metaTitle' => $pageData->meta_title,
            'metaDescription' => $pageData->meta_description,
            'additionalServices' => self::availableAdditionalServices(),
        ]);
    }

    private static function availableAdditionalServices(): array
    {
        $pages = WebsiteServicePages::additional();
        $active = Page::where('is_active', true)->whereIn('slug', array_keys($pages))
            ->pluck('slug');

        return array_intersect_key($pages, array_flip($active->all()));
    }

    public static function serviceDefaults(): array
    {
        return [
            'wash-and-iron' => [
                'icon' => 'fa-solid fa-shirt',
                'ar' => [
                    'title' => 'غسيل وكي الملابس في الرياض | كلين ستيشن',
                    'meta_description' => 'خدمة غسيل وكي الملابس اليومية في الرياض من كلين ستيشن. غسيل منفصل 100% لكل عميل، كي بالبخار، مع استلام وتوصيل وتتبع عبر التطبيق.',
                    'name' => 'غسيل وكي',
                    'tagline' => 'خدمات الغسيل اليومي بالرياض',
                    'headline' => 'غسيل وكي الملابس باحترافية',
                    'description' => 'تقدم كلين ستيشن خدمة غسيل وكي الملابس اليومية الشاملة للعملاء في مدينة الرياض، مصممة خصيصاً لتوفير وقتك وجهدك وضمان أقصى درجات النظافة والأناقة لملابسك. نعتمد سياسة الغسيل المنفصل 100% لكل طلب على حدة لتجنب اختلاط الملابس، مع استخدام مساحيق منظفة ومعطرات فاخرة وآمنة على الأنسجة. يتم الكي بأحدث أجهزة البخار الاحترافية للمحافظة على ألوان وشكل قطعك المفضلة، من الثياب والقمصان إلى الملابس الكاجوال واليومية، مع خدمة استلام وتوصيل حتى باب منزلك عبر تطبيق كلين ستيشن الذكي.',
                    'suitable_title' => 'القطع المناسبة لخدمة الغسيل والكي',
                    'suitable_items' => [
                        'الثياب البيضاء والملونة.',
                        'القمصان الرسمية والعملية.',
                        'الملابس القطنية والكاجوال.',
                        'البناطيل وملابس الرياضة.',
                    ],
                    'sections' => [
                        [
                            'title' => 'كيف نعالج ونفرز الطلبات؟',
                            'description' => 'يتم استلام غسيلك في حقائب مغلقة ومحفورة برقم طلبك. في المغسلة، يقوم فريق متخصص بفرز الملابس حسب اللون ونوع الأنسجة والتأكد من إرشادات العناية بالقطعة. تُغسل كل شحنة عميل بشكل منفصل تماماً في دورة غسيل خاصة، ثم تنتقل لمرحلة التجفيف والكي بالبخار والتعطير والتغليف الأنيق.'
                        ],
                        [
                            'title' => 'الاستلام والتوصيل والتتبع',
                            'description' => 'بمجرد إرسال الطلب عبر التطبيق، يصلك مندوب كلين ستيشن للاستلام في الوقت المحدد. يمكنك تتبع حالة الطلب مرحلة بمرحلة من الاستلام والتغسيل وحتى التوصيل لباب بيتك.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'هل يتم غسيل ملابسي بشكل منفصل؟',
                            'a' => 'نعم، تلتزم كلين ستيشن بسياسة الغسيل المنفصل 100% لكل عميل على حدة لضمان الخصوصية والنظافة التامة.'
                        ],
                        [
                            'q' => 'كم يستغرق وقت تسليم الطلب؟',
                            'a' => 'مدة خدمة الغسيل والكي المعتادة :service_duration حسب مواعيد الاستلام المحددة في التطبيق.'
                        ]
                    ]
                ],
                'en' => [
                    'title' => 'Wash & Iron Laundry in Riyadh | Clean Station',
                    'meta_description' => 'Professional wash and iron laundry in Riyadh with separate order handling, garment care, pickup, delivery and app tracking.',
                    'name' => 'Wash & Iron',
                    'tagline' => 'Daily Laundry Service in Riyadh',
                    'headline' => 'Professional Wash & Iron Laundry Services',
                    'description' => 'Clean Station provides a complete daily Wash & Iron laundry service for customers across Riyadh, engineered to save your time while maintaining the highest hygiene and garment care standards. We operate under a strict 100% separate wash per customer policy to ensure complete hygiene and privacy. Premium detergent and fabric softeners protect your clothing colors and fibers. Garments are professionally steam pressed, folded or hung according to your preference, with seamless door-to-door pickup and delivery requested right from the Clean Station app.',
                    'suitable_title' => 'Items Suitable for Wash & Iron',
                    'suitable_items' => [
                        'Traditional Thobes & Shirts.',
                        'Work Shirts & Trousers.',
                        'Cotton & Casual Everyday Wear.',
                        'Activewear & T-Shirts.',
                    ],
                    'sections' => [
                        [
                            'title' => 'Sorting & Care Process',
                            'description' => 'Your laundry is collected in sealed bags labeled with your unique order ID. Our team sorts garments by color and fabric type according to care label instructions. Each order is washed independently in dedicated machines, followed by steam pressing, refreshing, and crisp packaging.'
                        ],
                        [
                            'title' => 'Pickup, Delivery & Real-Time Tracking',
                            'description' => 'Simply schedule your pickup time in the app. Our driver arrives at your doorstep, collects your items, and keeps you updated step-by-step until your clean laundry is delivered back.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'Are my clothes washed separately?',
                            'a' => 'Yes, Clean Station enforces a 100% separate wash policy for every customer order to guarantee complete hygiene and privacy.'
                        ],
                        [
                            'q' => 'What is the standard turnaround time?',
                            'a' => 'Standard Wash & Iron turnaround is typically :service_duration, depending on your selected pickup window in the app.'
                        ]
                    ]
                ]
            ],
            'dry-cleaning' => [
                'icon' => 'fa-solid fa-wand-magic-sparkles',
                'ar' => [
                    'title' => 'تنظيف جاف ودراي كلين في الرياض | كلين ستيشن',
                    'meta_description' => 'خدمة دراي كلين في الرياض للأقمشة الحساسة والبدل والفساتين، مع معالجة مناسبة للحالة واستلام وتوصيل من الباب.',
                    'name' => 'التنظيف الجاف',
                    'tagline' => 'العناية بالقطع الفاخرة بالرياض',
                    'headline' => 'التنظيف الجاف ودراي كلين احترافي',
                    'description' => 'توفر كلين ستيشن خدمة التنظيف الجاف الاحترافية (Dry Cleaning) المخصصة للملابس الفاخرة والأنسجة الحساسة التي تتطلب معالجة خاصة بدون استخدام الماء التقليدي. نستخدم تقنيات معالجة البقع المتطورة بالمذيبات العضوية الآمنة للمحافظة على ألياف الحرير، الصوف، الفرو، والبدل الرسمية والفساتين. يضمن خبراء العناية لدينا فحص كل قطعة بشكل مستقل وتحديد أسلوب التنظيف المناسب لها لمنع التلف أو انكماش الأقمشة، مع التغليف الفاخر والتوصيل المباشر لمنزلك في الرياض.',
                    'suitable_title' => 'القطع الموصى بها للتنظيف الجاف',
                    'suitable_items' => [
                        'البدل الرسمية والسترات (البلايزر).',
                        'فساتين السهرة والمناسبات.',
                        'الملابس المصنوعة من الحرير والصوف.',
                        'المعاطف الشتوية الثقيلة والبشت.',
                    ],
                    'sections' => [
                        [
                            'title' => 'معالجة البقع والفرز الدقيق',
                            'description' => 'تخضع كل قطعة لمعاينة أولية لتحديد مواضع البقع وإرشادات المصنع. يتم إزالة البقع يدوياً باستخدام مركبات آمنة مخصصة قبل إدخال القطعة في آلات التنظيف الجاف المتقدمة، متبوعة بالكبس والتشكيل بالبخار لإعادة رونق القطعة.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'ما الفرق بين التنظيف الجاف والغسيل العادي؟',
                            'a' => 'التنظيف الجاف يستخدم مذيبات سائلة خاصة بدلاً من الماء لحماية الأنسجة الحساسة والبدل من الانكماش أو تلف الألوان.'
                        ]
                    ]
                ],
                'en' => [
                    'title' => 'Dry Cleaning in Riyadh | Clean Station',
                    'meta_description' => 'Professional dry cleaning in Riyadh for suits, dresses and delicate fabrics with appropriate care, pickup and delivery.',
                    'name' => 'Dry Cleaning',
                    'tagline' => 'Delicate Garment Care in Riyadh',
                    'headline' => 'Expert Dry Cleaning & Garment Care',
                    'description' => 'Clean Station offers specialized Dry Cleaning services for luxury garments, suits, evening gowns, and delicate fabrics requiring water-free care across Riyadh. We utilize eco-safe organic solvent technology to lift tough stains without shrinking or damaging sensitive fibers like silk, wool, velvet, and intricate embroideries. Every garment undergoes individual pre-inspection and custom finishing to maintain original texture and shape, delivered straight to your door.',
                    'suitable_title' => 'Recommended Items for Dry Cleaning',
                    'suitable_items' => [
                        'Business Suits & Blazers.',
                        'Evening Dresses & Formal Gowns.',
                        'Silk, Cashmere & Wool Items.',
                        'Heavy Winter Coats & Traditional Cloaks.',
                    ],
                    'sections' => [
                        [
                            'title' => 'Precision Stain Treatment & Sorting',
                            'description' => 'Every garment undergoes pre-inspection for spot treatment and care label verification. Stains are manually treated with safe agents before entering advanced dry cleaning machines, followed by specialized steam finishing.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'What is the main benefit of dry cleaning?',
                            'a' => 'Dry cleaning uses specialized fluids instead of water, protecting delicate fabrics and suit structures from shrinking or fading.'
                        ]
                    ]
                ]
            ],
            'carpet-upholstery-cleaning' => [
                'icon' => 'fa-solid fa-couch',
                'ar' => [
                    'title' => 'تنظيف السجاد والمفروشات في الرياض | كلين ستيشن',
                    'meta_description' => 'خدمة تنظيف السجاد والمفروشات في الرياض مع معالجة البقع والأتربة حسب حالة القطعة والاستلام والتوصيل.',
                    'name' => 'تنظيف السجاد والمفروشات',
                    'tagline' => 'العناية بالسجاد والمفروشات بالرياض',
                    'headline' => 'تنظيف وتعقيم السجاد والمفروشات بالبخار',
                    'description' => 'تقدم كلين ستيشن خدمة تنظيف السجاد والموكيت والمفروشات المنزلية والتجارية المتخصصة في مدينة الرياض. تعتمد الخدمة على أجهزة غسيل مركزي حديثة ومساحيق تنظيف عميقة تساعد في إزالة الغبار والروائح الكريهة والبقع المستعصية دون التأثير على جودة الأنسجة أو ألوان السجاد. نضمن معالجة دقيقة للسجاد العجمي والحريري والتركستاني بأساليب آمنة، مع توفير الاستلام والتوصيل من وإلى منزلك بسهولة تامة.',
                    'suitable_title' => 'الأنواع والقطع المشمولة بالخدمة',
                    'suitable_items' => [
                        'السجاد الفاخر واليدوي والسجاد العجمي.',
                        'الموكيت والسجاد الخفيف والسميك.',
                        'أغطية المفروشات والكنب والستائر.',
                        'البطانيات والمفارش الشتوية.',
                    ],
                    'sections' => [
                        [
                            'title' => 'طريقة الغسيل والتعقيم الحراري',
                            'description' => 'يمر السجاد بمراحل متعددة تشمل نفض الغبار، الغسيل بالشامبو المخصص، الشطف الآلي، ثم التجفيف في غرف حرارية مخصصة تضمن القضاء على البكتيريا وحفظ جودة الصوف والألياف.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'كم يستغرق غسيل وتجفيف السجاد؟',
                            'a' => 'المدة المعتادة لغسيل وتجفيف السجاد :service_duration لضمان الجفاف التام في غرف تجفيف مخصصة.'
                        ]
                    ]
                ],
                'en' => [
                    'title' => 'Carpet & Upholstery Cleaning in Riyadh | Clean Station',
                    'meta_description' => 'Carpet, rug and upholstery cleaning in Riyadh with condition-appropriate cleaning, stain care, pickup and delivery.',
                    'name' => 'Carpet & Upholstery',
                    'tagline' => 'Carpet & Rug Care in Riyadh',
                    'headline' => 'Deep Carpet & Upholstery Cleaning',
                    'description' => 'Clean Station provides professional deep carpet, rug, and upholstery cleaning services across Riyadh. Utilizing advanced industrial washing and drying technology, we eliminate deep-seated dust, stubborn stains, and unpleasant odors while preserving carpet pile density and colors. From luxury Persian and oriental rugs to everyday home carpets and sofa covers, our process ensures deep hygiene and complete freshness with convenient door-to-door pickup & delivery.',
                    'suitable_title' => 'Items Handled',
                    'suitable_items' => [
                        'Oriental, Silk & Persian Rugs.',
                        'Area Rugs & Living Room Carpets.',
                        'Curtains & Upholstery Covers.',
                        'Blankets & Comforters.',
                    ],
                    'sections' => [
                        [
                            'title' => 'Deep Washing & Thermal Sanitization',
                            'description' => 'Rugs undergo multi-stage deep cleaning including dust extraction, shampoo washing, automated rinsing, and climate-controlled thermal drying to eliminate allergens.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'How long does carpet cleaning take?',
                            'a' => 'Carpet washing and thorough climate-controlled drying typically take :service_duration.'
                        ]
                    ]
                ]
            ],
            'shoe-care' => [
                'icon' => 'fa-solid fa-shoe-prints',
                'ar' => [
                    'title' => 'تنظيف والعناية بالأحذية في الرياض | كلين ستيشن',
                    'meta_description' => 'خدمة تنظيف والعناية بالأحذية الرياضية والجلدية والشمواه في الرياض مع الاستلام والتوصيل.',
                    'name' => 'العناية بالأحذية',
                    'tagline' => 'خدمة العناية بالأحذية بالرياض',
                    'headline' => 'تنظيف والعناية الفائقة بالأحذية',
                    'description' => 'تقدم كلين ستيشن خدمة تنظيف وتلميع الأحذية المتخصصة في مدينة الرياض للأحذية الرياضية، الجلدية الرسمية، والأحذية القماشية والشمواه. نعتمد تقنيات التنظيف اليدوي الدقيق باستخدام فرش ومحاليل متخصصة لإزالة الأوساخ والبقع دون الإضرار بالمواد الأصلية أو نعل الحذاء، متبوعة بالتعقيم الداخلي والتلميع لإعادة رونق أحذيتك المفضلة مع خدمة استلام وتوصيل مريحة.',
                    'suitable_title' => 'أنواع الأحذية المشمولة',
                    'suitable_items' => [
                        'الأحذية الرياضية (Sneakers).',
                        'الأحذية الجلدية الرسمية.',
                        'أحذية الشمواه والقماش.',
                        'الأحذية النسائية والصنادل الفاخرة.',
                    ],
                    'sections' => [
                        [
                            'title' => 'العناية اليدوية والتعقيم',
                            'description' => 'يتم تنظيف كل حذاء يدوياً خطوة بخطوة مع استخدام قوالب الحفظ، ومستحضرات ترطيب الجلد، والتعقيم بالأشعة لحماية الحذاء وإطالة عمره.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'كيف يتم تنظيف أحذية الشمواه؟',
                            'a' => 'يتم تنظيف الشمواه يدويًا بواسطة فرش خاصة ومحاليل جافة مخصصة لتجنب بقع الماء والتلف.'
                        ]
                    ]
                ],
                'en' => [
                    'title' => 'Shoe Cleaning & Care in Riyadh | Clean Station',
                    'meta_description' => 'Professional shoe cleaning and care in Riyadh for sneakers, leather and suede with pickup and delivery.',
                    'name' => 'Shoe Care',
                    'tagline' => 'Shoe Cleaning Service in Riyadh',
                    'headline' => 'Premium Footwear Cleaning & Care',
                    'description' => 'Clean Station offers detailed shoe cleaning, conditioning, and polishing services in Riyadh for sneakers, formal leather shoes, canvas, and suede footwear. Our shoe care specialists utilize handcrafted techniques, specialized brushes, and premium cleaning solutions to safely remove dirt, stains, and scuffs without compromising material integrity. Internal sanitization and deodorization restore freshness to your favorite footwear with easy doorstep pickup and delivery.',
                    'suitable_title' => 'Types of Footwear Serviced',
                    'suitable_items' => [
                        'Athletic & Luxury Sneakers.',
                        'Formal Leather Dress Shoes.',
                        'Suede & Canvas Shoes.',
                        'Women’s Heels & Designer Footwear.',
                    ],
                    'sections' => [
                        [
                            'title' => 'Hand Restoration & Sanitization',
                            'description' => 'Each shoe is meticulously hand-cleaned, shaped, conditioned with leather balm, and sanitized internally to restore pristine comfort and aesthetics.'
                        ]
                    ],
                    'faqs' => [
                        [
                            'q' => 'How are suede shoes cleaned safely?',
                            'a' => 'Suede is cleaned dry using specialized brass and bristle brushes along with waterless foam cleaners to preserve texture.'
                        ]
                    ]
                ]
            ]
        ] + WebsiteServicePages::additional();
    }

    public function servicePost(Request $request, $slug)
    {
        $lang = app()->getLocale();
        $allServicesData = self::serviceDefaults();

        $serviceConfig = $allServicesData[$slug][$lang] ?? null;

        // Try to load Category model as well
        $category = Category::with('translations')->where('slug', $slug)->first();

        if (!$serviceConfig && !$category) {
            return abort(404, 'Service not found');
        }

        $title = $serviceConfig['title'] ?? ($category ? $category->name : 'Service');
        $metaDescription = $serviceConfig['meta_description'] ?? ($category ? $category->description : '');

        $isAdditional = isset(WebsiteServicePages::additional()[$slug]);
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', $slug)->where('is_active', true)
            ->first();
        abort_if($isAdditional && !$pageData, 404);

        if ($pageData && $serviceConfig) {
            $translation = $pageData->translate($lang);
            if (filled($translation?->title)) {
                $serviceConfig['headline'] = $translation->title;
            }
            if (filled($translation?->description)) {
                $serviceConfig['description'] = trim(strip_tags(html_entity_decode($translation->description, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            }
            $title = filled($translation?->meta_title) ? $translation->meta_title : $title;
            $metaDescription = filled($translation?->meta_description) ? $translation->meta_description : $metaDescription;

            foreach (['service-item' => 'suitable_items', 'service-section' => 'sections', 'service-faq' => 'faqs'] as $template => $key) {
                $sections = $pageData->sections->where('template', $template);
                if ($pageData->service_content_managed || $sections->isNotEmpty()) {
                    $serviceConfig[$key] = $sections->map(function ($section) use ($lang, $template) {
                        $content = $section->translate($lang);
                        $heading = trim(strip_tags($content?->title ?? ''));
                        $description = trim(strip_tags(html_entity_decode($content?->description ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                        return match ($template) {
                            'service-item' => $heading,
                            'service-faq' => ['q' => $heading, 'a' => $description],
                            default => ['title' => $heading, 'description' => $description],
                        };
                    })->values()->all();
                }
            }
        }

        $configuredFreeDelivery = Setting::where('key', 'free_delivery')->value('value');
        $freeDeliveryMin = is_numeric($configuredFreeDelivery) && (float) $configuredFreeDelivery >= 0
            ? (float) $configuredFreeDelivery : null;

        $serviceDuration = match ($slug) {
            'wash-and-iron', 'dry-cleaning' => WebsiteTiming::clothes($lang),
            'carpet-upholstery-cleaning' => WebsiteTiming::carpet($lang),
            default => null,
        };
        if ($serviceDuration !== null) {
            foreach ($serviceConfig['faqs'] ?? [] as $index => $faq) {
                $serviceConfig['faqs'][$index]['a'] = str_replace(':service_duration', $serviceDuration, $faq['a']);
            }
        }

        return view('pages.single-service', [
            'page' => $pageData,
            'slug' => $slug,
            'serviceConfig' => $serviceConfig,
            'serviceDuration' => $serviceDuration,
            'category' => $category,
            'title' => $title,
            'description' => $metaDescription,
            'freeDeliveryMin' => $freeDeliveryMin,
            'metaTitle' => $title,
            'metaDescription' => $metaDescription,
            'icon' => $allServicesData[$slug]['icon'] ?? 'fa-solid fa-shirt',
            ...($slug === 'economy-bags' ? WebsiteBagPrices::catalog() : []),
        ]);
    }

    public function pricing()
    {
        $settings = Setting::get()->keyBy('key')->map(function($item){
            return $item->value;
        });
        // The economic-bag panel uses the same catalog as the homepage.
        $productRelations = ['products' => function($q) {
            $q->where('status', 'active');
        }, 'translations', 'products.translations', 'products.subCategory'];
        $categories = Category::with($productRelations)
        ->where('status', 'active')
        ->where(function($q) {
            $q->whereIn('type', ['clothes'])
              ->orWhereIn('slug', ['carpets-furnishings', WebsiteBagPrices::CATEGORY_SLUG]);
        })
        ->whereNull('parent_id')
        ->get();

        $lang = app()->getLocale();
        $title = $lang === 'ar' ? 'قائمة أسعار الغسيل والتنظيف الجاف | كلين ستيشن' : 'Laundry & Dry Cleaning Prices | Clean Station';
        $configuredFreeDelivery = $settings['free_delivery'] ?? null;
        $hasFreeDeliveryThreshold = is_numeric($configuredFreeDelivery) && (float) $configuredFreeDelivery >= 0;
        $threshold = $hasFreeDeliveryThreshold ? rtrim(rtrim(number_format((float) $configuredFreeDelivery, 2, '.', ''), '0'), '.') : null;
        $metaDescription = $lang === 'ar'
            ? 'اطلع على أسعار الغسيل والكي، التنظيف الجاف، السجاد والمفروشات والعناية بالأحذية.'
            : 'View Clean Station prices for laundry, ironing, dry cleaning, carpets, upholstery and shoe care.';
        if ($threshold !== null) {
            $metaDescription .= $lang === 'ar'
                ? ' الاستلام والتوصيل مجاني للطلبات ' . $threshold . ' ريال فأكثر وفق السياسة المعتمدة.'
                : ' Free pickup and delivery applies to orders of SAR ' . $threshold . '+ under the approved policy.';
        }

        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'pricing')->where('is_active', true)
            ->first();

        $pageTranslation = $pageData?->translate($lang);
        $title = $pageTranslation?->meta_title ?: ($pageTranslation?->title ?: $title);
        $metaDescription = $pageTranslation?->meta_description ?: ($pageTranslation?->description ?: $metaDescription);

        return view('pages.pricing', [
            'page' => $pageData,
            'categories' => $categories,
            'settings' => $settings,
            ...WebsiteBagPrices::catalog(),
            'freeDeliveryMin' => $hasFreeDeliveryThreshold ? (float) $configuredFreeDelivery : null,
            'title' => $title,
            'metaTitle' => $title,
            'metaDescription' => $metaDescription,
            'description' => $metaDescription,
        ]);
    }

    public function coverage()
    {
        $configuredFreeDelivery = Setting::where('key', 'free_delivery')->value('value');
        $freeDeliveryMin = is_numeric($configuredFreeDelivery) && (float) $configuredFreeDelivery >= 0
            ? (float) $configuredFreeDelivery : null;
        $pageData = Page::with(['translations', 'sections.translations'])
            ->whereIn('slug', ['coverage', 'riyadh'])->where('is_active', true)
            ->first();

        // Load Riyadh and Al-Mubarraz active cities and their active districts
        $cities = \Core\Info\Models\City::whereIn('id', [2, 13])
            ->with(['districts' => function($q) {
                $q->where('status', 'active');
            }, 'translations', 'districts.translations'])
            ->orderByRaw('FIELD(id, 2, 13)')
            ->get();

        // Keep the public list and its count in sync while legacy duplicate rows
        // are still referenced by saved addresses. Normalize the known spelling
        // variants before selecting the lowest-ID display record for each city.
        $normalizeDistrictName = static function (?string $name): string {
            $name = trim((string) $name);
            $name = preg_replace('/^حي\s+/u', '', $name) ?? $name;
            return strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي']);
        };

        foreach ($cities as $city) {
            $seenDistricts = [];
            $districts = $city->districts
                ->sortBy('id')
                ->filter(function ($district) use (&$seenDistricts, $normalizeDistrictName) {
                    $name = $normalizeDistrictName($district->translate('ar')?->name);
                    if ($name === '' || $name === $normalizeDistrictName('غير موجود بالقائمة') || isset($seenDistricts[$name])) {
                        return false;
                    }
                    $seenDistricts[$name] = true;
                    return true;
                })
                ->values();
            $city->setRelation('districts', $districts);
        }

        $lang = app()->getLocale();
        $title = $lang === 'ar' ? 'تغطية الأحياء والمدن | كلين ستيشن' : 'Coverage & Active Districts | Clean Station';
        $metaDescription = $lang === 'ar'
            ? 'اكتشف المدن والأحياء المغطاة بخدمات كلين ستيشن لاستلام وتوصيل الغسيل في السعودية.'
            : 'Discover the cities and districts covered by Clean Station laundry pickup and delivery services in Saudi Arabia.';

        $pageTranslation = $pageData?->translate($lang);
        $title = $pageTranslation?->meta_title ?: ($pageTranslation?->title ?: $title);
        $metaDescription = $pageTranslation?->meta_description ?: ($pageTranslation?->description ?: $metaDescription);

        return view('pages.riyadh', [
            'page' => $pageData,
            'cities' => $cities,
            'districtLinks' => WebsiteRiyadhDistricts::available(),
            'freeDeliveryMin' => $freeDeliveryMin,
            'title' => $title,
            'metaTitle' => $title,
            'metaDescription' => $metaDescription,
            'description' => $metaDescription,
        ]);
    }
    public function district(string $slug)
    {
        $available = WebsiteRiyadhDistricts::available();
        abort_unless(isset($available[$slug]), 404);

        $locale = app()->getLocale();
        $copy = WebsiteRiyadhDistricts::localizedCopy($available[$slug], $locale);
        $page = Page::with('translations')->where('slug', 'riyadh/'.$slug)->where('is_active', true)->firstOrFail();
        $translation = $page->translate($locale, false);

        return view('pages.district', [
            'page' => $page,
            'title' => $translation?->title ?: $copy['title'],
            'description' => filled($translation?->description)
                ? trim(strip_tags(html_entity_decode($translation->description, ENT_QUOTES | ENT_HTML5, 'UTF-8')))
                : $copy['description'],
            'metaTitle' => $translation?->meta_title ?: $copy['meta_title'],
            'metaDescription' => $translation?->meta_description ?: $copy['meta_description'],
            'districtLinks' => $slug === 'north-riyadh' ? array_intersect_key($available, array_flip(WebsiteRiyadhDistricts::NORTH_SLUGS)) : [],
        ]);
    }

    public function blog()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'blogs')->where('is_active',true)
            ->first();
        $posts = Blog::published()->with('translations')->latest()->paginate(9);

        if (!$pageData) {
            return abort(404, 'Service not found');
        }

        return view('pages.blog', [
            'page' => $pageData,
            'blogIntroduction' => $pageData->blogIntroduction(app()->getLocale()),
            'title' => $pageData->title,
            'description' => $pageData->content,
            'metaTitle' => $pageData->meta_title,
            'metaDescription' => $pageData->meta_description,
            'posts' => $posts,
            'has_pagination' => true,
        ]);
    }
    public function blogPost(Request $request,$slug)
    {
        $blog = Blog::published()->with('translations')->where('slug',$slug)->first();
        if(!$blog){
            $redirect = BlogSlugRedirect::where('old_slug', $slug)->first();

            if ($redirect && $redirect->new_slug === null) {
                return response()->view('errors.404', [], 410)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            if ($redirect && Blog::published()->where('slug', $redirect->new_slug)->exists()) {
                $target = route('blogs-single', ['slug' => $redirect->new_slug]);
                $query = $request->getQueryString();

                return redirect()->to($target . ($query ? '?' . $query : ''), 301);
            }

            return response()->view('errors.404', [], 404)
                ->header('X-Robots-Tag', 'noindex, follow');
        }
        return view('pages.single-blog', [
            'blog' => $blog,
            'title' => $blog->title,
            'description' => \Illuminate\Support\Str::limit(strip_tags($blog->content), 300),
            'metaTitle' => $blog->meta_title,
            'metaDescription' => $blog->meta_description,
        ]);
    }
    public function siteMap()
    {
        $maps = ['sitemap-pages.xml'];
        if (Blog::published()->exists() || Page::where('slug', 'blogs')->where('is_active', true)->exists()) {
            $maps[] = 'sitemap-blog.xml';
        }
        if (WebsiteRiyadhDistricts::available()) {
            $maps[] = 'sitemap-districts.xml';
        }

        return response()->view('sitemap-index', compact('maps'))->header('Content-Type', 'application/xml');
    }

    public function siteMapPages()
    {
        $cmsPaths = [
            'services' => '/services', 'b2b' => '/b2b', 'why-us' => '/why-us', 'faq' => '/faq',
            'app' => '/app-features', 'contact' => '/contact-us', 'terms' => '/terms', 'privacy' => '/privacy',
        ];
        $active = Page::where('is_active', true)->whereIn('slug', array_keys($cmsPaths))->pluck('slug')->all();
        $services = array_diff(WebsiteServicePages::SLUGS, array_keys(WebsiteServicePages::additional()));
        $paths = ['', '/pricing', '/riyadh', '/gifts', ...array_values(array_intersect_key($cmsPaths, array_flip($active)))];
        foreach ([...$services, ...array_keys(self::availableAdditionalServices())] as $slug) {
            $paths[] = '/services/'.$slug;
        }

        return $this->siteMapUrls(array_fill_keys($paths, null));
    }

    public function siteMapBlog()
    {
        return $this->siteMapUrls($this->siteMapBlogEntries());
    }

    private function siteMapBlogEntries()
    {
        $entries = Blog::published()->orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->mapWithKeys(fn (Blog $post) => ['/blogs/'.$post->slug => $post->updated_at?->toISOString()]);
        if (Page::where('slug', 'blogs')->where('is_active', true)->exists()) {
            $entries->prepend(null, '/blogs');
        }

        return $entries;
    }

    public function siteMapDistricts()
    {
        $paths = array_map(fn (string $slug) => '/riyadh/'.$slug, array_keys(WebsiteRiyadhDistricts::available()));

        return $this->siteMapUrls(array_fill_keys($paths, null));
    }

    private function siteMapUrls(iterable $entries)
    {
        return response()->view('sitemap', compact('entries'))->header('Content-Type', 'application/xml');
    }

    public function terms()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
        ->where('slug', 'terms')->where('is_active',true)
        ->first();

    if (!$pageData) {
        return abort(404, 'Service not found');
    }

    $isArabic = app()->getLocale() === 'ar';
    $legalTitle = $isArabic ? 'الشروط والأحكام | كلين ستيشن' : 'Terms and Conditions | Clean Station';
    return view('terms', [
        'page' => $pageData,
        'title' => $legalTitle,
        'description' => $pageData->content,
        'metaTitle' => $pageData->meta_title ?: $legalTitle,
        'metaDescription' => filled($pageData->meta_description) ? $pageData->meta_description : ($isArabic ? 'اطّلع على الشروط والأحكام الخاصة باستخدام خدمات كلين ستيشن.' : 'Read the terms and conditions for using Clean Station services.'),
    ]);
    }
    public function privacy()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
        ->where('slug', 'privacy')->where('is_active',true)
        ->first();
        if (!$pageData) {
            return abort(404, 'Service not found');
        }
        $isArabic = app()->getLocale() === 'ar';
        $legalTitle = $isArabic ? 'سياسة الخصوصية | كلين ستيشن' : 'Privacy Policy | Clean Station';
        return view('privacy', [
            'page' => $pageData,
            'title' => $legalTitle,
            'description' => $pageData->content,
            'metaTitle' => $pageData->meta_title ?: $legalTitle,
            'metaDescription' => filled($pageData->meta_description) ? $pageData->meta_description : ($isArabic ? 'تعرّف على كيفية جمع كلين ستيشن لمعلوماتك واستخدامها وحمايتها.' : 'Learn how Clean Station collects, uses, and protects your information.'),
        ]);
    }

    /**
     * Display the new landing page preview
     *
     * @return \Illuminate\Http\Response
     */
    public function land()
    {
        $pageData = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'home')->where('is_active', true)
            ->first();

        if (!$pageData) {
            return abort(404, 'Page not found');
        }

        return view('pages.home', [
            'title'           => $pageData->title,
            'description'     => $pageData->description,
            'metaTitle'       => $pageData->meta_title,
            'metaDescription' => $pageData->meta_description,
            'page'            => $pageData,
        ]);
    }

    /**
     * Get dynamic sample products grouped by service prices
     *
     * @param int $limit
     * @return array
     */
    protected function getDynamicSampleProducts($limit = 10)
    {
        $products = Product::with(['translations', 'subCategory.translations'])
            ->where('status', 'active')
            ->where('is_package', 0)
            ->whereIn('type', ['clothes'])
            ->get();

        $grouped = [];

        foreach ($products as $p) {
            $arName = trim($p->translate('ar') ? $p->translate('ar')->name : $p->name);
            $enName = trim($p->translate('en') ? $p->translate('en')->name : $arName);

            // Normalize arabic key for grouping variations
            $normKey = preg_replace('/[إأآا]/u', 'ا', mb_strtolower($arName));

            if (!isset($grouped[$normKey])) {
                $grouped[$normKey] = [
                    'name_ar' => $arName,
                    'name_en' => $enName,
                    'wash_iron' => null,
                    'iron_only' => null,
                    'dry_clean' => null,
                    'service_count' => 0,
                ];
            }

            $subName = $p->subCategory ? ($p->subCategory->translate('ar')->name ?? $p->subCategory->name) : '';

            if (str_contains($subName, 'كوي') && str_contains($subName, 'غسيل')) {
                $grouped[$normKey]['wash_iron'] = $p->price;
                $grouped[$normKey]['service_count']++;
            } elseif (str_contains($subName, 'كوي')) {
                $grouped[$normKey]['iron_only'] = $p->price;
                $grouped[$normKey]['service_count']++;
            } elseif (str_contains($subName, 'جاف') || str_contains($subName, 'دراي')) {
                $grouped[$normKey]['dry_clean'] = $p->price;
                $grouped[$normKey]['service_count']++;
            }
        }

        // Filter to items that have at least one price
        $validItems = array_values(array_filter($grouped, function ($item) {
            return $item['wash_iron'] !== null || $item['iron_only'] !== null || $item['dry_clean'] !== null;
        }));

        // Shuffle so products change dynamically across visits
        shuffle($validItems);

        // Sort by service count descending so complete items show first while retaining randomness
        usort($validItems, function ($a, $b) {
            return $b['service_count'] <=> $a['service_count'];
        });

        return array_slice($validItems, 0, $limit);
    }

    /**
     * Flowers & Gifts Page (الورود والهدايا)
     *
     * @return \Illuminate\Http\Response
     */
    public function gifts()
    {
        $lang = LaravelLocalization::getCurrentLocale() ?: app()->getLocale();
        $isRtl = $lang === 'ar';

        // Settings for whatsapp, phone, etc.
        $settings = Setting::all()->keyBy('key')->map->value;
        $page = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'gifts')
            ->where('is_active', true)
            ->first();
        $heroSection = $page?->sections->firstWhere('template', 'gifts-hero');
        $heroTranslation = $heroSection?->translate($lang);

        return view('landing.gifts', [
            'settings' => $settings,
            'isRtl' => $isRtl,
            'lang' => $lang,
            'page' => $page,
            'heroSection' => $heroSection,
            'heroTranslation' => $heroTranslation,
        ]);
    }
}
