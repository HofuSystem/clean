<?php

namespace App\Support;

class ServiceCardDefaults
{
    public static function all(): array
    {
        return [
            ['/services/wash-and-iron', 'fa-solid fa-shirt', ['غسيل وكوي', 'تسليم خلال 21 إلى 24 ساعة', 'للملابس اليومية والثياب والقمصان مع غسيل منفصل 100% وكي دقيق بالبخار.', 'تفاصيل الخدمة والأسعار'], ['Wash & Iron', '21–24 Hour Turnaround', 'Daily wear, thobes, and shirts washed 100% separately and crisp steam pressed.', 'View Details & Pricing']],
            ['/services/dry-cleaning', 'fa-solid fa-wand-magic-sparkles', ['التنظيف الجاف (دراي كلين)', 'حماية تامة للأنسجة', 'عناية فائقة بالأقمشة الحساسة، البدل الرسمية، وفساتين السهرة بمذيبات عضوية آمنة.', 'تفاصيل الخدمة والأسعار'], ['Professional Dry Cleaning', 'Fiber Protection', 'Premium care for suits, delicate fabrics, and evening gowns using eco-safe solvents.', 'View Details & Pricing']],
            ['/services/carpet-upholstery-cleaning', 'fa-solid fa-rug', ['تنظيف السجاد والموكيت', 'تعقيم ومعالجة بقع', 'تنظيف عميق وتعقيم بالبخار لإزالة الأتربة والبقع والروائح واستعادة رونق السجاد.', 'تفاصيل الخدمة والأسعار'], ['Carpet & Rug Cleaning', 'Deep Disinfection', 'Deep steam cleaning and sanitization removing allergens, dust, and stubborn spots.', 'View Details & Pricing']],
            ['/services/carpet-upholstery-cleaning', 'fa-solid fa-couch', ['تنظيف المفروشات والستائر', 'بخار حراري مكثف', 'تجفيف وتعقيم متكامل للمفروشات والستائر والبطانيات لضمان بيئة صحية خالية من العث.', 'تفاصيل الخدمة والأسعار'], ['Upholstery & Curtains', 'Thermal Steam', 'Thorough thermal sanitization for curtains, duvets, and linens ensuring pristine freshness.', 'View Details & Pricing']],
            ['/services/shoe-care', 'fa-solid fa-shoe-prints', ['سبا والعناية بالأحذية', 'تنظيف وترميم يدوي', 'تنظيف يدوي متقدم وترميم للأحذية الرياضية والجلدية والشنط لتعود كالجديدة.', 'تفاصيل الخدمة والأسعار'], ['Shoe & Sneaker Spa', 'Hand Care', 'Hand restoration and deep cleaning for sneakers, leather footwear, and luxury bags.', 'View Details & Pricing']],
            ['/b2b', 'fa-solid fa-building', ['حلول الشركات وقطاع الأعمال B2B', 'عقود وباقات مخصصة', 'خدمات غسيل دورية وشاملة للفنادق والمستشفيات والشقق المخدومة مع نظام LMS لتتبع الطلبات.', 'طلب عرض سعر للشركات'], ['B2B Corporate & Hospitality', 'Custom Retainers', 'Bulk linen management and uniform laundering for hotels, clinics, and enterprises.', 'Request Corporate Proposal']],
        ];
    }
}
