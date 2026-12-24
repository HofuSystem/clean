<?php

namespace Tests\Feature\Audit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class LaundryGuidesTest extends IsolatedAuditTestCase
{
    public function test_guide_edits_preserve_editor_changes_and_only_apply_once(): void
    {
        Schema::create('blogs', function (Blueprint $t) {
            $t->id();
            $t->string('slug');
            $t->string('status')->default('publish');
            $t->timestamp('published_at')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('blog_translations', function (Blueprint $t) {
            $t->id();
            $t->integer('blog_id');
            $t->string('locale');
            $t->text('content');
            $t->string('meta_title');
            $t->string('meta_description')->nullable();
        });

        $cases = [
            ['5-reasons-to-choose-dry-cleaning', 'ar', 'في عالم الموضة والملابس النسائية الفاخرة، لم يعد الغسيل مجرد مهمة منزلية روتينية، بل أصبح فنًا من فنون العناية بالأناقة. فهناك فرق كبير بين الغسيل الجاف والغسيل العادي، خاصة عندما يتعلق الأمر بالعبايات، الفساتين، أو الملابس المصنوعة من الأقمشة الحساسة مثل الحرير والقطن الفاخر.', 'services/dry-cleaning'],
            ['5-reasons-to-choose-dry-cleaning', 'en', 'In the world of fashion and luxury women’s wear, laundry is no longer a simple household chore; it’s an art of preserving elegance.', 'services/dry-cleaning'],
            ['dry-clean-vs-regular-wash', 'ar', 'يكون الدراي كلين خيارا مناسبا لبعض الملابس الرجالية، خصوصا البدل والقطع الحساسة، عندما توصي به بطاقة العناية أو تتطلبه طبيعة القماش وتركيب القطعة.', 'services/dry-cleaning'],
            ['dry-clean-vs-regular-wash', 'en', 'Clean Station provides dry cleaning and garment-care services in Riyadh with pickup and delivery. The right cleaning method depends on the garment, its construction and the care label.', 'services/dry-cleaning'],
            ['laundry-pickup-delivery-riyadh', 'ar', 'غسيل الملابس من المهام اليومية التي قد تأخذ وقتا أكثر مما نتوقع. فرز الملابس واختيار طريقة العناية المناسبة والذهاب إلى المغسلة ثم العودة للاستلام كلها خطوات تضاف إلى جدول اليوم.', 'riyadh'],
            ['laundry-pickup-delivery-riyadh', 'en', 'Laundry is one of those everyday tasks that can quietly take more time than expected. Sorting clothes, choosing the right care method, making a trip to the laundry and returning again for collection can easily become another item on a busy schedule.', 'riyadh'],
        ];
        $tail = '<h2>Original</h2><p>Other text</p>';
        foreach ($cases as [$slug, $locale, $intro]) {
            if ($locale === 'ar') {
                $id = DB::table('blogs')->insertGetId(['slug' => $slug]);
            }
            $legacy = $slug === '5-reasons-to-choose-dry-cleaning'
                ? '<a href="https://cleanstation.app/'.$locale.'/services/womens-laundry">More</a>' : '';
            DB::table('blog_translations')->insert([
                'blog_id' => $id, 'locale' => $locale,
                'content' => '<p class="intro"><span>'.$intro.'</span></p>'.$legacy.$tail,
                'meta_title' => $slug === '5-reasons-to-choose-dry-cleaning' && $locale === 'en'
                    ? 'Dry Cleaning vs Regular Washing | Clean Station' : 'Editor title',
            ]);
        }

        $migration = require database_path('migrations/2026_12_25_000001_refresh_laundry_guides.php');
        $migration->up();
        $snapshot = DB::table('blog_translations')->orderBy('id')->get();
        foreach ($cases as $i => [$slug, $locale, $intro, $path]) {
            $row = $snapshot[$i];
            $this->assertStringContainsString('https://cleanstation.app/'.$locale.'/'.$path.'"', $row->content);
            $this->assertStringNotContainsString('womens-laundry', $row->content);
            $this->assertStringEndsWith($tail, $row->content);
            $this->assertSame($i === 1 ? 'Dry Cleaning vs Washing for Abayas and Dresses | Clean Station' : 'Editor title', $row->meta_title);
        }
        $migration->up();
        $this->assertEquals($snapshot, DB::table('blog_translations')->orderBy('id')->get());

        DB::table('blog_translations')->where('id', 1)->update(['content' => '<p>Edited</p>']);
        DB::table('blogs')->where('id', 2)->update(['status' => 'draft']);
        DB::table('blog_translations')->where('id', 3)->update(['content' => '<p>'.$cases[2][2].'</p>']);
        $edited = DB::table('blog_translations')->orderBy('id')->get();
        $migration->up();
        $migration->down();
        $this->assertEquals($edited, DB::table('blog_translations')->orderBy('id')->get());
    }
}
