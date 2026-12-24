<?php

namespace App\Support;

use Core\Pages\Models\Faq;
use Core\Pages\Models\Page;
use Core\Pages\Services\WebsitePageIntroduction;

class WebsiteFaqs
{
    public static function forPage(?Page $page): array
    {
        if (! $page || $page->sections->whereIn('template', ['faq', WebsitePageIntroduction::TEMPLATE])->isEmpty()) {
            return [];
        }

        return self::questions();
    }

    public static function questions(): array
    {
        return Faq::with('translations')->orderByRaw('COALESCE(sort_order, id)')->orderBy('id')
            ->get()->filter(fn ($faq) => filled($faq->question) && filled($faq->answer))
            ->map(fn ($faq) => ['q' => $faq->question, 'a' => $faq->answer])->values()->all();
    }

    public static function forHome(?Page $page, string $lang, ?float $minimum): array
    {
        $items = ($page?->sections ?? collect())->where('template', 'home-faq-item')->map(function ($section) use ($lang) {
            $translation = $section->translate($lang, false);

            return [$translation?->title, strip_tags($translation?->description ?? '')];
        });

        $answers = [];
        foreach ($items as [$question, $answer]) {
            if (blank($question) || blank($answer) || ($minimum === null && str_contains($answer, ':free_delivery'))) {
                continue;
            }
            $answers[] = [
                'q' => $question,
                'a' => str_replace([':free_delivery', ':clothes_duration'], [(string) $minimum, WebsiteTiming::clothes($lang)], $answer),
            ];
        }

        return $answers;
    }
}
