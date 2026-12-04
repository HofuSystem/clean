<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class PrepareBlogContentImages extends Command
{
    protected $signature = 'website:prepare-blog-images {--apply : Create WebP copies and update article image URLs}';
    protected $description = 'Find local PNG/JPEG article images and optionally replace their URLs with WebP copies';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $apply = (bool) $this->option('apply');
        $counts = ['available' => 0, 'missing' => 0, 'updated' => 0, 'errors' => 0];
        $known = [];

        DB::table('blog_translations')->whereNotNull('content')->orderBy('id')->chunkById(100, function ($rows) use ($disk, $apply, &$counts, &$known) {
            foreach ($rows as $row) {
                $original = (string) $row->content;
                $content = preg_replace_callback('~(<img\b[^>]*\bsrc\s*=\s*)(["\'])([^"\']+)\2~i', function ($match) use ($disk, $apply, &$counts, &$known) {
                    $url = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (!preg_match('~^(?:https?://(?:www\.)?cleanstation\.app)?/storage/([a-zA-Z0-9_/-]+\.(?:png|jpe?g))$~i', $url, $parts)
                        || str_contains($parts[1], '..')) {
                        return $match[0];
                    }
                    $path = $parts[1];
                    if (!array_key_exists($path, $known)) {
                        if (!$disk->exists($path)) {
                            $counts['missing']++;
                            $known[$path] = null;
                        } else {
                            $counts['available']++;
                            $known[$path] = preg_replace('~\.(?:png|jpe?g)$~i', '.article-webp-' . substr(hash('sha256', $disk->get($path)), 0, 12) . '.webp', $path);
                        }
                    }
                    $target = $known[$path];
                    if (!$apply || !$target) return $match[0];

                    try {
                        if (!$disk->exists($target)) {
                            $encoded = (string) Image::make($disk->get($path))->encode('webp', 82);
                            if (!$disk->put($target, $encoded)) throw new \RuntimeException('Unable to save WebP copy');
                        }
                        $size = @getimagesizefromstring($disk->get($target));
                        if (!$size || ($size['mime'] ?? '') !== 'image/webp') throw new \RuntimeException('Invalid WebP copy');
                        $newUrl = preg_replace('~' . preg_quote($path, '~') . '$~', $target, $url);
                        return $match[1] . $match[2] . htmlspecialchars($newUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8') . $match[2];
                    } catch (\Throwable $e) {
                        $counts['errors']++;
                        $this->warn('Skipped image: ' . $path);
                        return $match[0];
                    }
                }, $original);
                if ($apply && $content !== null && $content !== $original) {
                    $updated = DB::transaction(function () use ($row, $original, $content) {
                        $current = DB::table('blog_translations')->where('id', $row->id)->lockForUpdate()->value('content');
                        if ($current !== $original) return 0;
                        return DB::table('blog_translations')->where('id', $row->id)->update(['content' => $content]);
                    });
                    if ($updated) $counts['updated']++;
                    else {
                        $counts['errors']++;
                        $this->warn('Article changed during processing; it was not overwritten.');
                    }
                }
            }
        });

        $this->info(($apply ? 'Applied' : 'Preview') . ': ' . json_encode($counts));
        return ($counts['errors'] || ($apply && $counts['missing'])) ? self::FAILURE : self::SUCCESS;
    }
}
