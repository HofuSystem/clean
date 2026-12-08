<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
    @foreach ($entries as $path => $lastModified)
        @foreach (['ar', 'en'] as $locale)
            <url>
                <loc>https://cleanstation.app/{{ $locale }}{{ $path }}</loc>
                @if ($lastModified)
                    <lastmod>{{ $lastModified }}</lastmod>
                @endif
                @foreach (['ar' => 'ar', 'ar-SA' => 'ar', 'en' => 'en', 'en-SA' => 'en', 'x-default' => 'ar'] as $hreflang => $language)
                    <xhtml:link rel="alternate" hreflang="{{ $hreflang }}" href="https://cleanstation.app/{{ $language }}{{ $path }}" />
                @endforeach
            </url>
        @endforeach
    @endforeach
</urlset>
