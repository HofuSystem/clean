@if(!empty($questions))
    @php
        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            '@id' => $pageUrl.'#'.($faqAnchor ?? 'faq'),
            'inLanguage' => $language === 'ar' ? 'ar-SA' : 'en-SA',
            'mainEntity' => array_map(static fn ($faq) => [
                '@type' => 'Question',
                'name' => $faq['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
            ], array_values($questions)),
        ];
    @endphp
    <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($faqSchema) !!}</script>
@endif
