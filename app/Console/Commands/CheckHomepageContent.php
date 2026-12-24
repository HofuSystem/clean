<?php

namespace App\Console\Commands;

use Core\Pages\Models\Page;
use Core\Pages\Services\HomepageSectionCopy;
use Core\Pages\Services\WebsitePageIntroduction;
use Illuminate\Console\Command;

class CheckHomepageContent extends Command
{
    protected $signature = 'website:check-home';

    protected $description = 'Report missing Arabic and English homepage content without changing any records';

    public function handle(): int
    {
        $page = Page::with(['translations', 'sections.translations'])
            ->where('slug', 'home')->where('is_active', true)->first();
        if (! $page) {
            $this->error('No active homepage.');

            return self::FAILURE;
        }

        $intro = $page->sections->contains('template', WebsitePageIntroduction::TEMPLATE)
            ? WebsitePageIntroduction::TEMPLATE : 'hero';
        $fields = [
            $intro => 'title small_title description',
            'home-hero-stat' => 'title small_title', 'home-hero-fact' => 'title',
            'order-modes' => 'title small_title', 'home-order-item' => 'title description',
            'pricing' => 'title small_title description', 'home-pricing-copy' => 'small_title description',
            'why-us' => 'title small_title', 'home-why-item' => 'title description',
            'services' => 'title small_title', 'home-journey-item' => 'title description',
            'home-stat-item' => 'title small_title', 'home-duration-stat' => 'title',
            'app-features' => 'title small_title', 'home-app-item' => 'title description',
            'testimonials' => 'title small_title', 'faq' => 'title', 'home-faq-item' => 'title description',
            'home-closing-cta' => 'title small_title description link_text steps_text',
            'home-mobile-cta' => 'title small_title',
        ];
        $missing = [];
        foreach ($fields as $template => $names) {
            $sections = $page->sections->where('template', $template);
            if ($sections->isEmpty()) {
                $missing[] = [$template, '-', 'ar/en', 'section absent'];
            }
            foreach ($sections as $section) {
                foreach (['ar', 'en'] as $lang) {
                    $copy = $section->translate($lang, false);
                    foreach (explode(' ', $names) as $field) {
                        if (! HomepageSectionCopy::hasDescription($copy?->{$field})) {
                            $missing[] = [$template, $section->id, $lang, $field];
                        }
                    }
                }
            }
        }
        foreach (['ar', 'en'] as $lang) {
            $copy = $page->translate($lang, false);
            foreach (['title', 'meta_title', 'meta_description'] as $field) {
                if (blank($copy?->{$field})) {
                    $missing[] = ['home', $page->id, $lang, $field];
                }
            }
        }
        if ($missing) {
            $this->table(['Template', 'ID', 'Locale', 'Missing'], $missing);
            $this->warn('Review before publishing. Intentionally empty fields can stay empty.');
        } else {
            $this->info('Homepage content is present in both languages.');
        }

        return self::SUCCESS;
    }
}
