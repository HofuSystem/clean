<?php

namespace Tests\Feature\Audit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IsolatedAuditTestCase;

class PrepareBlogContentImagesTest extends IsolatedAuditTestCase
{
    private string $diskRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->diskRoot = sys_get_temp_dir() . '/cleanstation-blog-images-' . bin2hex(random_bytes(8));
        config(['filesystems.disks.public' => ['driver' => 'local', 'root' => $this->diskRoot, 'throw' => true]]);
        Storage::purge('public');
        Schema::create('blog_translations', function (Blueprint $table) {
            $table->id();
            $table->longText('content')->nullable();
        });
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        Storage::disk('public')->put('images/example.png', $png);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);
        parent::tearDown();
    }

    public function test_preview_and_conversion_preserve_original_and_unrelated_urls(): void
    {
        $original = '<p><img alt="detail" src="https://cleanstation.app/storage/images/example.png"><img src="/storage/images/missing.png"><img src="https://example.com/picture.png"></p>';
        DB::table('blog_translations')->insert(['content' => $original]);

        $this->artisan('website:prepare-blog-images')->assertExitCode(0);
        $this->assertSame($original, DB::table('blog_translations')->value('content'));
        $this->artisan('website:prepare-blog-images', ['--apply' => true])->assertExitCode(1);

        $content = DB::table('blog_translations')->value('content');
        $this->assertStringContainsString('alt="detail"', $content);
        $this->assertStringContainsString('/storage/images/missing.png', $content);
        $this->assertStringContainsString('https://example.com/picture.png', $content);
        $this->assertMatchesRegularExpression('~example\.article-webp-[0-9a-f]{12}\.webp~', $content);
        $this->assertTrue(Storage::disk('public')->exists('images/example.png'));
        $this->assertCount(2, Storage::disk('public')->files('images'));

        $this->artisan('website:prepare-blog-images', ['--apply' => true])->assertExitCode(1);
        $this->assertSame($content, DB::table('blog_translations')->value('content'));
        $this->assertCount(2, Storage::disk('public')->files('images'));
    }
}
