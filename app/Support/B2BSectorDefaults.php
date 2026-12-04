<?php

namespace App\Support;

class B2BSectorDefaults
{
    public static function bullets(int $id, string $locale): array
    {
        $items = [
            10 => ['ar' => ['بياضات ومفارش فندقية', 'عناية خاصة بملابس النزلاء', 'تسليم مجدول يومياً'], 'en' => ['Hotel linens & bedding', 'Guest garment care', 'Daily scheduled delivery']],
            11 => ['ar' => ['تعقيم حراري ومكافحة عدوى', 'أرواب الأطباء والتمريض', 'تغليف صحي معزول'], 'en' => ['Thermal sanitization & hygiene', 'Medical scrubs & lab coats', 'Sealed hygienic packaging']],
            12 => ['ar' => ['مناشف فائقة النعومة', 'معالجة بقع الزيوت والصبغات', 'روائح منعشة تدوم'], 'en' => ['Ultra-soft luxury towels', 'Dye & oil stain removal', 'Long-lasting fresh scents']],
            13 => ['ar' => ['مناشف المشتركين الرياضية', 'تعقيم مضاد للروائح', 'تسليم دفعات سريعة'], 'en' => ['Member workout towels', 'Anti-odor sanitization', 'High-frequency batch turnaround']],
        ];
        $fallback = ['ar' => ['خدمة مخصصة للمنشآت', 'تسليم مرن ومجدول', 'فواتير ضريبية موحدة'], 'en' => ['Tailored B2B service', 'Flexible schedule', 'Unified tax invoicing']];
        return ($items[$id] ?? $fallback)[$locale === 'ar' ? 'ar' : 'en'];
    }
}
