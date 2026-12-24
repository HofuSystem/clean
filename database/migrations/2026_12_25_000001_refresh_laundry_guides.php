<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach ($this->guides() as $slug => $translations) {
                $blog = DB::table('blogs')->where('slug', $slug)->where('status', 'publish')
                    ->whereNull('deleted_at')
                    ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
                    ->lockForUpdate()->first();
                if (!$blog) {
                    continue;
                }

                foreach ($translations as $locale => $guide) {
                    $query = DB::table('blog_translations')->where('blog_id', $blog->id)->where('locale', $locale);
                    $row = $query->lockForUpdate()->first();
                    if (!$row || !preg_match('~<p\b[^>]*>(.*?)</p>~is', (string) $row->content, $match, PREG_OFFSET_CAPTURE)) {
                        continue;
                    }

                    // Keep editor formatting changes, images and links intact when the introduction has evolved.
                    [$inner, $offset] = $match[1];
                    if (trim(strip_tags($inner)) !== $guide['before'] || preg_match('~<(?!/?(?:span|strong)\b)~i', $inner)) {
                        continue;
                    }

                    $content = substr_replace($row->content, $guide['after'], $offset, strlen($inner));
                    foreach ($guide['links'] ?? [] as $old => $new) {
                        $content = str_replace('href="https://cleanstation.app/'.$locale.'/services/'.$old.'"',
                            'href="https://cleanstation.app/'.$locale.$new.'"', $content);
                    }
                    $changes = ['content' => $content];
                    foreach (['meta_title', 'meta_description'] as $field) {
                        if (isset($guide[$field]) && ($row->$field ?? null) === $guide[$field][0]) {
                            $changes[$field] = $guide[$field][1];
                        }
                    }
                    $query->update($changes);
                    DB::table('blogs')->where('id', $blog->id)->update(['updated_at' => now()]);
                }
            }
        });
    }

    public function down(): void
    {
        // Editorial content remains editable. Never overwrite subsequent dashboard changes on rollback.
    }

    private function guides(): array
    {
        return [
            '5-reasons-to-choose-dry-cleaning' => [
                'ar' => [
                    'before' => 'في عالم الموضة والملابس النسائية الفاخرة، لم يعد الغسيل مجرد مهمة منزلية روتينية، بل أصبح فنًا من فنون العناية بالأناقة. فهناك فرق كبير بين الغسيل الجاف والغسيل العادي، خاصة عندما يتعلق الأمر بالعبايات، الفساتين، أو الملابس المصنوعة من الأقمشة الحساسة مثل الحرير والقطن الفاخر.',
                    'after' => 'الغسيل الجاف (الدراي كلين) ينظّف الملابس بمذيب خاص، بينما يستخدم الغسيل العادي الماء والمنظّف. كيف تختارين بينهما لعباية مطرّزة أو فستان مبطّن؟ ابدئي ببطاقة العناية بالقطعة كاملة، فالبطانة والتطريز قد يتطلبان عناية مختلفة عن القماش الخارجي. إذا كانت البطاقة تنص على التنظيف الجاف فقط، اختاري <a href="https://cleanstation.app/ar/services/dry-cleaning">خدمة الدراي كلين في الرياض</a> واذكري تفاصيل الزينة عند الطلب.',
                    'links' => ['womens-laundry' => '/services'],
                    'meta_title' => ['الفرق بين الغسيل الجاف والعادي | كلين ستيشن', 'ما هو الغسيل الجاف؟ الفرق عن الغسيل العادي للعبايات والفساتين | كلين ستيشن'],
                    'meta_description' => ['تعرف على الفرق بين الغسيل الجاف والغسيل العادي، ومتى تحتاج الملابس لكل طريقة، وكيف تختار العناية المناسبة لأقمشتك وملابسك.', 'هل تحتاج عبايتك أو فستانك إلى دراي كلين؟ تعرّفي على الفرق بين الغسيل الجاف والعادي وكيف تختارين طريقة التنظيف حسب بطاقة العناية والبطانة والتطريز.'],
                ],
                'en' => [
                    'before' => 'In the world of fashion and luxury women’s wear, laundry is no longer a simple household chore; it’s an art of preserving elegance.',
                    'after' => 'Dry cleaning uses a solvent, while regular washing uses water and detergent. For an embroidered abaya or a lined dress, check the care label for the whole garment. The lining or beadwork may need different care from the outer fabric. If the label says “dry clean only”, choose <a href="https://cleanstation.app/en/services/dry-cleaning">dry cleaning in Riyadh</a> and mention any embellishments when ordering.',
                    'links' => ['womens-laundry' => '/services'],
                    'meta_title' => ['Dry Cleaning vs Regular Washing | Clean Station', 'Dry Cleaning vs Washing for Abayas and Dresses | Clean Station'],
                ],
            ],
            'dry-clean-vs-regular-wash' => [
                'ar' => [
                    'before' => 'يكون الدراي كلين خيارا مناسبا لبعض الملابس الرجالية، خصوصا البدل والقطع الحساسة، عندما توصي به بطاقة العناية أو تتطلبه طبيعة القماش وتركيب القطعة.',
                    'after' => 'هل تحتاج البدلة والقميص إلى الخدمة نفسها؟ راجع بطاقة كل قطعة على حدة. إذا كانت بطاقة الجاكيت تنص على التنظيف الجاف فقط، اختر <a href="https://cleanstation.app/ar/services/dry-cleaning">الدراي كلين للبدل في الرياض</a>. أما القميص الذي تسمح بطاقته بالغسيل والكي، فيمكنك اختيار <a href="https://cleanstation.app/ar/services/wash-and-iron">خدمة الغسيل والكي</a> له.',
                ],
                'en' => [
                    'before' => 'Clean Station provides dry cleaning and garment-care services in Riyadh with pickup and delivery. The right cleaning method depends on the garment, its construction and the care label.',
                    'after' => 'Do your suit and shirt need the same treatment? Check each label separately. For a jacket marked “dry clean only”, select <a href="https://cleanstation.app/en/services/dry-cleaning">suit dry cleaning in Riyadh</a>. If the shirt label allows both washing and ironing, choose <a href="https://cleanstation.app/en/services/wash-and-iron">wash and iron</a> for the shirt.',
                    'links' => ['mens-laundry' => '/services/wash-and-iron'],
                ],
            ],
            'laundry-pickup-delivery-riyadh' => [
                'ar' => [
                    'before' => 'غسيل الملابس من المهام اليومية التي قد تأخذ وقتا أكثر مما نتوقع. فرز الملابس واختيار طريقة العناية المناسبة والذهاب إلى المغسلة ثم العودة للاستلام كلها خطوات تضاف إلى جدول اليوم.',
                    'after' => 'لطلب غسيل الملابس مع الاستلام والتوصيل في الرياض، تحقّق أولًا من <a href="https://cleanstation.app/ar/riyadh">تغطية حيّك</a> ثم حدّد عنوانك وموعدي الاستلام والتسليم في تطبيق كلين ستيشن. إذا أردت معرفة الإجمالي قبل تأكيد الطلب، راجع <a href="https://cleanstation.app/ar/pricing">أسعار الغسيل والكي</a> واختر الطلب التفصيلي وحدّد القطع. في الطلب السريع يتولى الفريق عدّ القطع وتسعيرها بعد الاستلام.',
                    'meta_description' => ['اكتشف كيف تسهّل خدمة غسيل الملابس مع الاستلام والتوصيل يومك في الرياض، مع حلول عملية للعناية بالملابس والمفروشات من كلين ستيشن.', 'تحقّق من تغطية حيّك في الرياض واختر موعدي استلام الملابس وتسليمها. تعرّف على الفرق بين الطلب السريع والتفصيلي وكيف تراجع السعر قبل التأكيد.'],
                ],
                'en' => [
                    'before' => 'Laundry is one of those everyday tasks that can quietly take more time than expected. Sorting clothes, choosing the right care method, making a trip to the laundry and returning again for collection can easily become another item on a busy schedule.',
                    'after' => 'To schedule laundry pickup in Riyadh, <a href="https://cleanstation.app/en/riyadh">check your district</a>, then select your address and pickup and delivery times in the Clean Station app. To see the total before confirming, review the <a href="https://cleanstation.app/en/pricing">laundry prices</a> and select your items in a detailed order. With a quick order, the team counts and prices your items after pickup.',
                    'meta_description' => ['Discover how professional laundry pickup and delivery can simplify your routine in Riyadh, with convenient garment and fabric care from Clean Station.', 'Check laundry pickup coverage in Riyadh, choose pickup and delivery times, and see how to review item prices before confirming your Clean Station order.'],
                ],
            ],
        ];
    }
};
