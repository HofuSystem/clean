<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NanoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // The singleton also marks a completed initial installation. Never restore removed items.
            if (DB::table('nano_settings')->where('id', 1)->exists()) {
                return;
            }
            $city = DB::table('city_translations')->whereIn('name', ['الرياض', 'Riyadh'])->value('city_id');
            $config = [
                'enabled' => false, 'cities' => $city ? [(int) $city] : [],
                'methods' => ['card'], 'max_photos' => 4, 'banner' => null,
                'ar' => 'سيتواصل معك فريق سمارت فابريك لترتيب المعاينة وتأكيد السعر والموعد.',
                'en' => 'Smart Fabric will contact you to arrange the inspection and confirm the price and date.',
                'services' => [],
            ];
            $services = [
                'furniture' => ['عزل الأثاث', 'Furniture protection', [
                    ['كرسي سفرة', 'Dining chair', 225], ['كنبة مفردة', 'Armchair', 345],
                    ['كنبة شخصين', 'Two-seat sofa', 690], ['كنبة ثلاثية', 'Three-seat sofa', 1035],
                    ['بف', 'Pouf', 195], ['كرسي بار', 'Bar stool', 195], ['ليزي بوي مفرد', 'Recliner', 345],
                    ['بنش 1.5 م', 'Bench 1.5 m', 345], ['مخدات ديكور', 'Cushion', 45],
                ]],
                'carpet' => ['عزل السجاد', 'Carpet protection', [
                    ['صوف', 'Wool', 225], ['حرير', 'Silk', 0],
                ]],
                'marble' => ['حماية الرخام', 'Marble protection', [
                    ['مطبخ أو بوفيه حتى 60 سم', 'Kitchen or buffet up to 60 cm', 345],
                    ['جزيرة أو طاولة قهوة أو باب مصعد حتى متر', 'Island, coffee table or elevator door up to 1 m', 445],
                    ['طاولة سفرة حتى 1.5 متر', 'Dining table up to 1.5 m', 545],
                    ['سطح أعرض من 1.5 متر', 'Wider than 1.5 m', 0],
                ]],
                'thermal' => ['التظليل الحراري', 'Window insulation', [
                    ['تظليل الواجهات الزجاجية', 'Window film', 245],
                ]],
            ];
            $descriptions = [
                'furniture' => ['ar' => 'اختر عدد القطع لكل صنف. نؤكد السعر بعد المعاينة.', 'en' => 'Choose the quantity of each item. We confirm the price after inspection.'],
                'carpet' => ['ar' => 'أدخل طول وعرض كل سجادة بالمتر. يعتمد السعر النهائي على القياس الفعلي.', 'en' => 'Enter each rug’s length and width in metres. We confirm the measurements on site.'],
                'marble' => ['ar' => 'اختر سطحًا أو أكثر وأرفق صورًا إن أردت. نحدد المساحة والسعر بعد المعاينة.', 'en' => 'Select one or more surfaces and optionally add photos. We measure and quote on site.'],
                'thermal' => ['ar' => 'أدخل عدد الواجهات التقريبي. يحدد الفريق المساحة ونوع العازل عند المعاينة.', 'en' => 'Enter the approximate window count. The team measures the area and selects a film on site.'],
            ];
            $timestamps = ['created_at' => now(), 'updated_at' => now()];
            foreach ($services as $key => [$ar,$en,$items]) {
                $id = DB::table('categories')->insertGetId($timestamps + [
                    'type' => 'nano', 'slug' => 'nano-'.$key, 'image' => '', 'status' => 'active',
                    'sort' => count($config['services']) + 1,
                ]);
                foreach (['ar' => $ar, 'en' => $en] as $locale => $name) {
                    DB::table('category_translations')->insert(compact('locale', 'name') + [
                        'category_id' => $id, 'intro' => $descriptions[$key][$locale],
                    ]);
                }
                $config['services'][$key] = [
                    'id' => $id, 'days' => [0, 1, 2, 3, 4, 5, 6],
                    'slots' => ['09:00-12:00', '12:00-15:00', '15:00-18:00', '18:00-21:00'],
                ];
                foreach ($items as $index => [$arabic,$english,$price]) {
                    $product = DB::table('products')->insertGetId($timestamps + [
                        'type' => 'nano', 'category_id' => $id, 'sku' => "nano-$key-$index",
                        'price' => $price, 'status' => $key === 'carpet' && ! $price ? 'not-active' : 'active',
                    ]);
                    foreach (['ar' => $arabic, 'en' => $english] as $locale => $name) {
                        DB::table('product_translations')->insert(compact('locale', 'name') + ['product_id' => $product]);
                    }
                }
            }
            // A disabled template, never activate an unapproved promotion or reuse an existing code.
            if (! DB::table('coupons')->where('code', 'NANO20')->exists()) {
                $coupon = DB::table('coupons')->insertGetId($timestamps + [
                    'code' => 'NANO20', 'order_type' => 'nano', 'status' => 'not-active', 'applying' => 'manual',
                    'type' => 'percentage', 'value' => 20, 'all_products' => true, 'all_users' => true, 'max_use_per_user' => 1,
                ]);
                foreach (['ar' => 'خصم النانو', 'en' => 'Nano discount'] as $locale => $title) {
                    DB::table('coupon_translations')->insert(compact('locale', 'title') + ['coupon_id' => $coupon]);
                }
            }
            DB::table('nano_settings')->insert($timestamps + ['id' => 1, 'config' => json_encode($config, JSON_THROW_ON_ERROR)]);
        });
    }
}
