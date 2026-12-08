<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Section;
use Core\Pages\Services\GiftDeliverySlotsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class GiftDeliverySlotsServiceTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::put('app_database_settings', []);
        config(['activitylog.enabled' => false]);
        Schema::create('pages', function (Blueprint $table): void { $table->id(); $table->string('slug'); $table->softDeletes(); });
        Schema::create('sections', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('page_id'); $table->string('template'); $table->integer('order')->nullable(); $table->timestamps(); $table->softDeletes(); });
        Schema::create('section_translations', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('section_id'); $table->string('locale'); $table->string('title')->nullable(); });
        DB::table('pages')->insert(['id' => 1, 'slug' => 'gifts']);
        DB::table('sections')->insert([
            ['id' => 1, 'page_id' => 1, 'template' => 'gift-delivery-item', 'order' => 1],
            ['id' => 2, 'page_id' => 1, 'template' => 'gift-slot-item', 'order' => 2],
            ['id' => 3, 'page_id' => 1, 'template' => 'gift-slot-item', 'order' => 3],
        ]);
        foreach ([2 => ['الأولى', 'First'], 3 => ['الثانية', 'Second']] as $id => [$ar, $en]) {
            DB::table('section_translations')->insert([['section_id' => $id, 'locale' => 'ar', 'title' => $ar], ['section_id' => $id, 'locale' => 'en', 'title' => $en]]);
        }
        $user = new class extends \Illuminate\Database\Eloquent\Model { public function can(string $permission): bool { return true; } };
        $guard = Mockery::mock();
        $guard->shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('guard')->andReturn($guard);
        Auth::shouldReceive('user')->andReturn($user);
    }

    private function base(): array
    {
        return [['id' => 2, 'order' => 2, 'ar' => 'الأولى', 'en' => 'First'], ['id' => 3, 'order' => 3, 'ar' => 'الثانية', 'en' => 'Second']];
    }

    public function test_periods_can_be_edited_added_deleted_and_reordered_together(): void
    {
        $payload = ['base' => $this->base(), 'slots' => [
            ['id' => 3, 'ar' => 'ثانية معدلة', 'en' => 'Second updated'],
            ['id' => null, 'ar' => 'جديدة', 'en' => 'New'],
        ]];
        DB::transaction(fn () => app(GiftDeliverySlotsService::class)->save(Section::findOrFail(1), json_encode($payload)));
        $this->assertSoftDeleted('sections', ['id' => 2]);
        $slots = Section::where('template', 'gift-slot-item')->with('translations')->orderBy('order')->get();
        $this->assertCount(2, $slots);
        $this->assertSame(['ثانية معدلة', 'جديدة'], $slots->map(fn ($slot) => $slot->translate('ar')->title)->all());
        $this->assertSame(['Second updated', 'New'], $slots->map(fn ($slot) => $slot->translate('en')->title)->all());
    }

    public function test_stale_data_does_not_overwrite_another_editor(): void
    {
        DB::table('section_translations')->where('section_id', 2)->where('locale', 'ar')->update(['title' => 'تعديل آخر']);
        $this->expectException(ValidationException::class);
        DB::transaction(fn () => app(GiftDeliverySlotsService::class)->save(Section::findOrFail(1), json_encode(['base' => $this->base(), 'slots' => []])));
    }

    public function test_an_unrelated_section_cannot_be_submitted_as_a_period(): void
    {
        $this->expectException(ValidationException::class);
        DB::transaction(fn () => app(GiftDeliverySlotsService::class)->save(Section::findOrFail(1), json_encode(['base' => $this->base(), 'slots' => [['id' => 1, 'ar' => 'أ', 'en' => 'A']]])));
    }

    public function test_can_add_multiple_periods_to_an_empty_list(): void
    {
        DB::table('section_translations')->delete();
        DB::table('sections')->whereIn('id', [2, 3])->delete();
        $slots = [['id' => null, 'ar' => 'أولى', 'en' => 'One'], ['id' => null, 'ar' => 'ثانية', 'en' => 'Two']];
        DB::transaction(fn () => app(GiftDeliverySlotsService::class)->save(Section::findOrFail(1), json_encode(['base' => [], 'slots' => $slots])));
        $this->assertSame(['أولى', 'ثانية'], Section::where('template', 'gift-slot-item')->with('translations')->orderBy('order')->get()->map(fn ($slot) => $slot->translate('ar')->title)->all());
    }

    public function test_invalid_period_rolls_back_card_changes(): void
    {
        try {
            DB::transaction(function (): void {
                $card = Section::findOrFail(1);
                $card->order = 50;
                $card->save();
                app(GiftDeliverySlotsService::class)->save($card, json_encode(['base' => $this->base(), 'slots' => [['id' => 2, 'ar' => 'فترة', 'en' => '']]]));
            });
            $this->fail('Invalid periods should be rejected');
        } catch (ValidationException) {
            $this->assertSame(1, DB::table('sections')->where('id', 1)->value('order'));
            $this->assertSame(2, Section::where('template', 'gift-slot-item')->count());
        }
    }

    public function test_all_periods_can_be_removed_without_removing_the_card(): void
    {
        DB::transaction(fn () => app(GiftDeliverySlotsService::class)->save(Section::findOrFail(1), json_encode(['base' => $this->base(), 'slots' => []])));
        $this->assertSame(0, Section::where('template', 'gift-slot-item')->count());
        $this->assertSame('gift-delivery-item', Section::findOrFail(1)->template);
    }
}
