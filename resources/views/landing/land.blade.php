@php
    use Core\Pages\Services\HomepageSectionCopy;
    use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
    use Illuminate\Support\Str;

    $lang = LaravelLocalization::getCurrentLocale() ?: app()->getLocale() ?: 'ar';
    $isRtl = ($lang === 'ar');
    $dir = LaravelLocalization::getCurrentLocaleDirection() ?: ($isRtl ? 'rtl' : 'ltr');
    $otherLocale = $isRtl ? 'en' : 'ar';
    $currRoute = \Illuminate\Support\Facades\Route::currentRouteName() ?: 'home';
    $otherLocaleUrl = LaravelLocalization::getLocalizedURL($otherLocale, route($currRoute, [], false), [], true);

    $homePage = $page ?? null;
    $sections = $homePage?->sections ?? collect();
    $homeCopy = fn (string $template) => $sections->firstWhere('template', $template)?->translate($lang, false);
    $homeSectionText = function (string $template, string $field) use ($homeCopy): string {
        $value = $homeCopy($template)?->{$field};

        return HomepageSectionCopy::hasDescription($value) ? $value : '';
    };
    $homeItems = fn (array $templates) => $sections->whereIn('template', $templates)
        ->filter(fn ($item) => HomepageSectionCopy::hasDescription($item->translate($lang, false)?->title))
        ->values();
    $heroImageUrl ??= null;
    $heroResponsive = \App\Support\WebsiteImages::attributes($heroImageUrl, false);
    $heroSizes = '(max-width: 600px) 216px, 249px';
    $bags ??= collect();
    $extraPrices ??= [];
    $sampleProducts ??= [];
    $testimonials = ($testimonials ?? collect())->filter(fn ($review) => filled($review->translate($lang, false)?->body));
    $freeDeliveryMin ??= null;

    $logoVal = config('app.logo');
    $logoSrc = $logoVal ? (Str::startsWith($logoVal, 'http') ? $logoVal : asset('storage/' . $logoVal)) : asset('assets/logo-main.png');
    $whatsappPhone = setting('whatsapp') ?: '966559098685';
    $appStoreLink = config('analytics.web_download_url');
    $gPlayLink = config('analytics.web_download_url');

    // Social Media Links
    $twitter = setting('twitter');
    $instagram = setting('instagram');
    $tiktok = setting('tiktok');
    $snapchat = setting('snapchat');
    $facebook = setting('facebook');
    $youtube = setting('youtube');
    $email = setting('email') ?: 'support@cleanstation.app';

    $homeTranslation = $homePage?->translate($lang, false);
    $actualDesc = trim((string) $homeTranslation?->meta_description);
    $seoTitle = trim((string) ($homeTranslation?->meta_title ?: $homeTranslation?->title)) ?: ($isRtl ? 'كلين ستيشن' : 'Clean Station');

    $pathSuffix = preg_replace('/^\/(ar|en)\b/', '', request()->getPathInfo());
    if ($pathSuffix === '') {
        $pathSuffix = '/';
    }

    $resolvedCanonicalUrl = \App\Support\CanonicalUrl::fromRequest(request(), config('app.url'));

    $seoImagePath = $homeTranslation?->seo_image ?: ($heroImageUrl ?: $homePage?->image);
    $seoImageUrl = $seoImagePath
        ? (Str::startsWith($seoImagePath, ['http://', 'https://']) ? $seoImagePath : asset('storage/' . ltrim($seoImagePath, '/')))
        : asset('assets/images/social-share-cover.jpg');
    $socialShareTitle = trim((string) ($homeTranslation?->social_share_title ?? ''));
    $socialShareDescription = trim((string) ($homeTranslation?->social_share_description ?? ''));
    $socialImagePath = $homeTranslation?->social_share_image;
    $socialShareImageUrl = $socialImagePath
        ? (Str::startsWith($socialImagePath, ['http://', 'https://']) ? $socialImagePath : asset('storage/' . ltrim($socialImagePath, '/')))
        : $seoImageUrl;
    $officialSameAs = collect(['twitter', 'instagram', 'tiktok', 'snapchat', 'youtube', 'facebook'])
        ->map(fn ($key) => trim((string) setting($key)))
        ->filter()->values()->all();
    $organizationLogo = config('app.logo')
        ? (Str::startsWith(config('app.logo'), 'http') ? config('app.logo') : asset('storage/' . config('app.logo')))
        : asset('assets/logo-main.png');
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $dir }}" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
@include('layouts.partials.agent-search')
@include('layouts.partials.gtm')
@vite(['resources/css/landing.css'])
@include('landing.partials.bag-option-assets', ['inlineBagStyles' => true])
@include('layouts.partials.branch-web')
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ config('app.icon') }}">

<title>{{ $seoTitle }}</title>
@if($actualDesc !== '')<meta name="description" content="{{ $actualDesc }}">@endif
<meta name="image" content="{{ $seoImageUrl }}">
<meta name="apple-itunes-app" content="app-id=1670950492">
<link rel="canonical" href="{{ $resolvedCanonicalUrl }}">

{{-- Hreflang – bilingual site (AR default, EN alternate) --}}
<link rel="alternate" hreflang="ar" href="https://cleanstation.app/ar{{ $pathSuffix !== '/' ? $pathSuffix : '' }}" />
<link rel="alternate" hreflang="ar-SA" href="https://cleanstation.app/ar{{ $pathSuffix !== '/' ? $pathSuffix : '' }}" />
<link rel="alternate" hreflang="en" href="https://cleanstation.app/en{{ $pathSuffix !== '/' ? $pathSuffix : '' }}" />
<link rel="alternate" hreflang="en-SA" href="https://cleanstation.app/en{{ $pathSuffix !== '/' ? $pathSuffix : '' }}" />
<link rel="alternate" hreflang="x-default" href="https://cleanstation.app/ar{{ $pathSuffix !== '/' ? $pathSuffix : '' }}" />

{{-- Match the preload to the visible hero candidate --}}
@if(!empty($heroImageUrl))
<link rel="preload" as="image" href="{{ $heroResponsive['preload'] ?? $heroResponsive['src'] ?? $heroImageUrl }}" fetchpriority="high" @if(!empty($heroResponsive['srcset'])) imagesrcset="{{ $heroResponsive['srcset'] }}" imagesizes="{{ $heroSizes }}" @endif>
@else
<link rel="preload" as="image" href="{{ asset('assets/images/app-screen.png') }}" fetchpriority="high">
@endif

<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="{{ $resolvedCanonicalUrl }}">
<meta property="og:site_name" content="Clean Station">
<meta property="og:locale" content="{{ $isRtl ? 'ar_SA' : 'en_US' }}">
<meta property="og:locale:alternate" content="{{ $isRtl ? 'en_US' : 'ar_SA' }}">
<meta property="og:title" content="{{ $socialShareTitle ?: $seoTitle }}">
<meta property="og:description" content="{{ $socialShareDescription ?: $actualDesc }}">
<meta property="og:image" content="{{ $socialShareImageUrl }}">
<meta property="og:image:secure_url" content="{{ $socialShareImageUrl }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $socialShareTitle ?: $seoTitle }}">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@Clean_station">
<meta name="twitter:title" content="{{ $socialShareTitle ?: $seoTitle }}">
<meta name="twitter:description" content="{{ $socialShareDescription ?: $actualDesc }}">
<meta name="twitter:image" content="{{ $socialShareImageUrl }}">
<script type="application/ld+json">
{!! json_encode(['@context' => 'https://schema.org', '@type' => 'WebPage', '@id' => $resolvedCanonicalUrl . '#webpage', 'url' => $resolvedCanonicalUrl, 'name' => $seoTitle, 'description' => $actualDesc, 'inLanguage' => $isRtl ? 'ar-SA' : 'en-SA', 'isPartOf' => ['@id' => 'https://cleanstation.app/#website'], 'publisher' => ['@id' => 'https://cleanstation.app/#organization'], 'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $seoImageUrl]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>

<!-- Structured Data (JSON-LD) - Complete Schema from Original Landing -->
@if($isRtl)
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://cleanstation.app/#organization",
      "name": "كلين ستيشن",
      "alternateName": "Clean Station",
      "url": "https://cleanstation.app",
      "logo": @json($organizationLogo),
      "sameAs": @json($officialSameAs),
      "areaServed": [
        { "@type": "City", "name": "Riyadh" },
        { "@type": "City", "name": "Al-Mubarraz" }
      ],
      "contactPoint": @json(\App\Support\WebsiteIdentity::contactPoint()),
      "makesOffer": [
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "تطبيق غسيل ملابس بالرياض",
            "serviceType": "Laundry App",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "غسيل وكوي الملابس",
            "serviceType": "Laundry and Ironing",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "دراي كلين بالرياض",
            "serviceType": "Dry Cleaning",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "استلام وتوصيل منزلي",
            "serviceType": "Pickup and Delivery",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "غسيل بطانيات ومفروشات بالرياض",
            "serviceType": "Blanket and Bedding Cleaning",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "غسيل سجاد وموكيت بالرياض",
            "serviceType": "Carpet and Rug Cleaning",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "تنظيف وتلميع الأحذية",
            "serviceType": "Shoe Cleaning",
            "areaServed": "Riyadh"
          }
        }
      ]
    },
    {
      "@type": "WebSite",
      "@id": "https://cleanstation.app/#website",
      "url": "https://cleanstation.app",
      "name": "كلين ستيشن",
      "alternateName": "Clean Station",
      "inLanguage": "ar-SA",
      "publisher": { "@id": "https://cleanstation.app/#organization" }
    },
    {
      "@type": "MobileApplication",
      "sameAs": @json(array_values(\App\Support\WebsiteIdentity::STORES)),
      "provider": { "@id": "https://cleanstation.app/#organization" },
      "@id": "https://cleanstation.app/#mobileapplication",
      "name": "كلين ستيشن",
      "alternateName": "Clean Station",
      "operatingSystem": "iOS, Android",
      "applicationCategory": "LifestyleApplication",
      "url": "https://cleanstation.app.link/?~channel=website&~feature=download_button&~campaign=website_download",
      "installUrl": "https://cleanstation.app.link/?~channel=website&~feature=download_button&~campaign=website_download",
      "downloadUrl": "https://cleanstation.app.link/?~channel=website&~feature=download_button&~campaign=website_download",
      "description": "تطبيق كلين ستيشن يقدم خدمات الغسيل، الكوي، الدراي كلين، البطانيات، السجاد، الاستلام والتوصيل داخل الرياض.",
      "areaServed": { "@type": "City", "name": "Riyadh" },
      "offers": { "@type": "Offer", "price": "0", "priceCurrency": "SAR" }
    }
  ]
}
</script>
@else
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://cleanstation.app/#organization",
      "name": "Clean Station",
      "alternateName": "كلين ستيشن",
      "url": "https://cleanstation.app",
      "logo": @json($organizationLogo),
      "sameAs": @json($officialSameAs),
      "areaServed": [
        { "@type": "City", "name": "Riyadh" },
        { "@type": "City", "name": "Al-Mubarraz" }
      ],
      "contactPoint": @json(\App\Support\WebsiteIdentity::contactPoint()),
      "makesOffer": [
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Laundry App in Riyadh",
            "serviceType": "Laundry App",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Laundry and Ironing",
            "serviceType": "Laundry and Ironing",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Dry Cleaning in Riyadh",
            "serviceType": "Dry Cleaning",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Doorstep Pickup and Delivery",
            "serviceType": "Pickup and Delivery",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Blanket and Bedding Cleaning",
            "serviceType": "Blanket and Bedding Cleaning",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Carpet and Rug Cleaning",
            "serviceType": "Carpet and Rug Cleaning",
            "areaServed": "Riyadh"
          }
        },
        {
          "@type": "Offer",
          "itemOffered": {
            "@type": "Service",
            "name": "Shoe Cleaning",
            "serviceType": "Shoe Cleaning",
            "areaServed": "Riyadh"
          }
        }
      ]
    },
    {
      "@type": "WebSite",
      "@id": "https://cleanstation.app/#website",
      "url": "https://cleanstation.app",
      "name": "Clean Station",
      "alternateName": "كلين ستيشن",
      "inLanguage": "en-SA",
      "publisher": { "@id": "https://cleanstation.app/#organization" }
    },
    {
      "@type": "MobileApplication",
      "sameAs": @json(array_values(\App\Support\WebsiteIdentity::STORES)),
      "provider": { "@id": "https://cleanstation.app/#organization" },
      "@id": "https://cleanstation.app/#mobileapplication",
      "name": "Clean Station",
      "alternateName": "كلين ستيشن",
      "operatingSystem": "iOS, Android",
      "applicationCategory": "LifestyleApplication",
      "url": "https://cleanstation.app.link/?~channel=website&~feature=download_button&~campaign=website_download",
      "installUrl": "https://cleanstation.app.link/?~channel=website&~feature=download_button&~campaign=website_download",
      "downloadUrl": "https://cleanstation.app.link/?~channel=website&~feature=download_button&~campaign=website_download",
      "description": "Clean Station app offers laundry, ironing, dry cleaning, blanket cleaning, carpet cleaning, and doorstep pickup and delivery in Riyadh.",
      "areaServed": { "@type": "City", "name": "Riyadh" },
      "offers": { "@type": "Offer", "price": "0", "priceCurrency": "SAR" }
    }
  ]
}
</script>
@endif

@php
    $homeFaqs = \App\Support\WebsiteFaqs::forHome($homePage, $lang, $freeDeliveryMin);
@endphp
@include('landing.partials.faq-schema', ['questions' => $homeFaqs, 'language' => $lang, 'pageUrl' => $resolvedCanonicalUrl])

<style>
:root{
  --navy:#1F3364; --blue:#01659f; --sky:#68C9E2; --mid:#4675B9; --sky-soft:#EAF6FB;
  --ink:#16222E; --muted:#475569; --line:#E3E8EE; --bg:#FFFFFF; --bg-2:#F5F8FB;
  --green:#3BA55C; --wa:#25D366;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:"Tajawal",system-ui,-apple-system,sans-serif;color:var(--ink);background:#FFFFFF;line-height:1.7}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}

/* Original Navbar Integration: Logo permanently on the left & larger */
#navbar .h-20{direction:ltr !important}
#navbar .hidden.xl\:flex, #navbar #nav-pill-menu{direction:{{ $isRtl ? 'rtl' : 'ltr' }} !important}
#navbar img.h-10,#navbar .h-10,#navbar a[href*="home"] img{height:58px !important;max-height:58px !important;width:auto !important;object-fit:contain !important;transition:all 0.2s}
@media (max-width:768px){
  #navbar, #navbar .h-20{height:60px !important}
  #navbar img.h-10,#navbar .h-10,#navbar a[href*="home"] img{height:38px !important;max-height:38px !important}
}

.btn{display:inline-flex;align-items:center;gap:8px;font-weight:600;font-size:14px;padding:10px 18px;border-radius:10px;border:1px solid transparent;cursor:pointer;transition:all 0.2s}
.btn-p{background:var(--navy);color:#fff}
.btn-p:hover{background:var(--mid)}
.btn-wa{background:var(--wa);color:#fff}
.btn-o{border-color:var(--line);color:var(--navy);background:#fff}
.btn-o:hover{border-color:var(--blue);color:var(--blue)}
.btn-lang{font-size:13px;padding:6px 14px;border:1px solid var(--line);border-radius:999px;color:var(--navy);background:var(--bg-2);font-weight:600}
.btn-lang:hover{border-color:var(--blue);color:var(--blue);background:#fff}

/* Page Containers */
.wrap{max-width:1100px;margin:0 auto;padding:0 24px}
section{padding:56px 0}
.kicker{display:inline-block;font-size:13px;font-weight:600;color:#01659f;background:var(--sky-soft);padding:3px 12px;border-radius:999px;margin-bottom:8px}
h1{font-size:42px;line-height:1.3;color:var(--navy);font-weight:700}
h2{font-size:28px;line-height:1.4;color:var(--navy);font-weight:700}
.sub{color:var(--muted);margin-top:6px;font-size:15px}

/* Single-line text wrap helper */
.nw{white-space:nowrap}
p,q,li,.desc,.fit{text-wrap:balance}

/* Platform Badge (Kicker) */
.sa-wrap{margin-bottom:12px}
.kicker.sa{display:inline-flex;align-items:center;gap:10px;margin:0;background:#ffffff;color:var(--navy);border:1px solid #DCE6F0;padding:6px 16px 6px 14px;font-size:14px;font-weight:600;border-radius:999px;box-shadow:0 2px 10px rgba(31,51,100,.06);white-space:nowrap}
.kicker.sa i{width:9px;height:9px;border-radius:50%;background:#0B7A3E;box-shadow:0 0 0 3px rgba(11,122,62,.15);flex:none}
.kicker.sa b{color:var(--navy);font-weight:700}
.kicker.sa em{width:1px;height:14px;background:#C9D5E2;flex:none}

/* Hero Section */
.hero{background:linear-gradient(160deg,#EEF7FC 0%,#fff 60%);padding:100px 0 28px}
.hero-grid{display:grid;grid-template-columns:1fr auto;gap:28px 48px;align-items:center}
.hero h1{font-size:40px;line-height:1.25;color:var(--navy);font-weight:700;margin:0 0 8px}
.hero .lead{font-size:16.5px;color:var(--ink);margin-top:6px;max-width:580px;line-height:1.65}
.facts{display:flex;flex-wrap:wrap;gap:8px 22px;margin-top:14px;max-width:620px}
.facts span{font-size:14px;color:var(--ink);display:inline-flex;gap:8px;align-items:center;font-weight:500}
.facts span::before{content:"";flex:none;width:20px;height:20px;background:var(--blue);-webkit-mask:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20width%3D%2724%27%20height%3D%2724%27%20viewBox%3D%270%200%2024%2024%27%20%3E%3Cpath%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%20stroke-width%3D%271.5%27%20d%3D%27m5%2014l3.5%203.5L19%206.5%27/%3E%3C/svg%3E") center/contain no-repeat;mask:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20width%3D%2724%27%20height%3D%2724%27%20viewBox%3D%270%200%2024%2024%27%20%3E%3Cpath%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%20stroke-width%3D%271.5%27%20d%3D%27m5%2014l3.5%203.5L19%206.5%27/%3E%3C/svg%3E") center/contain no-repeat}

.stores{display:flex;gap:12px;margin-top:18px;flex-wrap:wrap;align-items:center}
.store-link{display:inline-flex;align-items:center;justify-content:center;min-height:48px;transition:transform 0.2s ease;border-radius:8px}
.store-link:hover{transform:translateY(-2px)}
.store-badge-img{height:46px;min-height:46px;width:auto;border-radius:8px;display:block}

/* Hero Stats Bar: 5 Quality & Performance Metrics */
.stats-bar{grid-column:1 / -1;display:grid;grid-template-columns:repeat(5,1fr);background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px 0;margin-top:24px;box-shadow:0 1px 2px rgba(16,24,40,.04),0 8px 24px rgba(31,51,100,.05)}
.stats-bar > div{display:flex;flex-direction:column;gap:2px;padding:0 20px;border-inline-start:1px solid var(--line);text-align:center}
.stats-bar > div:first-child{border-inline-start:0}
.stats-bar b{font-size:26px;font-weight:700;line-height:1.15;color:var(--navy);font-variant-numeric:tabular-nums;white-space:nowrap;letter-spacing:-.3px}
.stats-bar span{font-size:13px;color:var(--muted);white-space:nowrap}

/* Hero Phone Mockup */
.hero-phone-wrapper{position:relative;display:flex;justify-content:center;align-items:center;perspective:1000px;margin:0 auto}
.hero-phone-mockup{
  position:relative;
  width:265px;
  height:510px;
  background:#0F172A;
  border-radius:42px;
  border:8px solid #1E293B;
  box-shadow:0 20px 50px -12px rgba(15,23,42,0.3), 0 8px 20px -4px rgba(0,0,0,0.12);
  overflow:hidden;
  transform:none;
  transition:transform .3s ease, box-shadow .3s ease;
  z-index:2;
}
.hero-phone-mockup:hover{transform:scale(1.02);box-shadow:0 25px 60px -12px rgba(15,23,42,0.4)}
.phone-dynamic-island{
  position:absolute;
  top:9px;
  left:50%;
  transform:translateX(-50%);
  width:80px;
  height:18px;
  background:#000000;
  border-radius:999px;
  z-index:10;
  box-shadow:inset 0 1px 2px rgba(255,255,255,0.15);
}
.phone-screen{width:100%;height:100%;overflow:hidden;background:#FFFFFF;border-radius:34px}
.phone-screen img{width:100%;height:100%;object-fit:cover;object-position:top center;display:block}

/* Hero Floating Badges */
.hero-badge{
  position:absolute;
  background:rgba(255,255,255,0.95);
  backdrop-filter:blur(10px);
  -webkit-backdrop-filter:blur(10px);
  border:1px solid rgba(227,232,238,0.9);
  border-radius:14px;
  padding:10px 14px;
  display:flex;
  align-items:center;
  gap:10px;
  box-shadow:0 12px 28px rgba(15,23,42,0.12);
  z-index:5;
  animation:floatBadge 4s ease-in-out infinite;
}
@keyframes floatBadge{
  0%,100%{transform:translateY(0)}
  50%{transform:translateY(-8px)}
}
.badge-time{top:18%;inset-inline-end:-20px}
.badge-service{bottom:22%;inset-inline-start:-20px;animation-delay:2s}
.badge-icon{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;font-size:15px;flex-shrink:0}
.icon-time{background:#DCFCE7;color:#15803D}
.icon-service{background:#E0F2FE;color:#0369a1}
.badge-text{display:flex;flex-direction:column;line-height:1.2;text-align:start}
.badge-text small{font-size:10px;color:#475569;font-weight:700;letter-spacing:.02em}
.badge-text b{font-size:12.5px;color:#0F172A;font-weight:700}

/* Order Widget Section */
.ow-section{background:var(--bg-2)}
.ow{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-top:24px}
.ow .card{border:1px solid var(--line);border-radius:18px;padding:20px 22px;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,0.02)}
.ow h3{font-size:18px;color:var(--navy);display:flex;justify-content:space-between;align-items:center;gap:8px}
.ow h3 small{font-size:12px;font-weight:600;color:#01659f;background:var(--sky-soft);padding:3px 10px;border-radius:999px}
.ow .desc{color:var(--ink);font-size:14px;margin-top:8px}
.ow .fit{color:var(--muted);font-size:13px;margin-top:4px}
.steps{display:flex;gap:6px;margin-top:14px;flex-wrap:wrap}
.steps span{font-size:13px;background:var(--bg-2);padding:4px 12px;border-radius:8px;color:var(--muted);font-weight:500}
.same-price{margin-top:14px;font-size:13px;color:var(--muted);text-align:center}

/* Pricing Section */
.pricing-section{border-top:1px solid var(--line)}
.bags{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:22px}
.bag{border:1px solid var(--line);border-radius:18px;padding:18px 20px;background:#fff;position:relative;display:flex;flex-direction:column;justify-content:space-between}
.bag .tag{position:absolute;top:-10px;inset-inline-end:14px;font-size:11px;font-weight:600;color:#fff;background:var(--blue);padding:2px 10px;border-radius:999px}
.bag h3, .bag h4{font-size:16px;font-weight:700;color:var(--navy)}
.bag .qty{display:block;font-size:12.5px;color:var(--muted);margin-top:2px}
.bag .price{font-size:24px;font-weight:700;color:var(--navy);margin-top:10px;line-height:1.2}
.bag .price small{font-size:13px;font-weight:500;color:var(--muted)}
.bag .ex{display:block;font-size:12.5px;color:var(--muted);margin-top:6px}

.ptbl{margin-top:24px;border:1px solid var(--line);border-radius:18px;overflow:hidden}
.ptbl .cap{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 18px;background:var(--bg-2);font-size:14px;font-weight:600}
.ptbl .cap a{font-size:13px;font-weight:600;color:var(--blue);min-height:48px;display:inline-flex;align-items:center;gap:.3em;padding:4px 8px}
.ptbl table{width:100%;border-collapse:collapse;font-size:14px}
.ptbl th{font-weight:500;color:var(--muted);font-size:12px;text-align:center;padding:10px 8px;border-bottom:1px solid var(--line)}
.ptbl th:first-child,.ptbl td:first-child{text-align:start;padding-inline-start:18px}
.ptbl td{text-align:center;padding:10px 8px;border-bottom:1px solid var(--line)}
.ptbl tr:last-child td{border-bottom:0}
.unit{font-size:12px;color:var(--muted)}
.foot-info{margin-top:14px;font-size:13px;color:var(--muted);text-align:center;display:flex;flex-wrap:wrap;justify-content:center;gap:6px 18px}
.foot-info a{color:var(--blue);font-weight:600;min-height:48px;display:inline-flex;align-items:center;padding:2px 8px}

/* Why Us */
.why-section{background:var(--bg-2);padding:64px 0}
.why-section .kicker{display:inline-block;text-align:start;margin:0 0 10px;width:fit-content;background:var(--sky-soft);color:#01659f;border-radius:999px;padding:4px 14px;font-size:12.5px;font-weight:600}
.why-section h2{text-align:start;font-size:28px;font-weight:700;color:var(--navy);margin:0 0 10px}
.why-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:24px}
.why{border:1px solid var(--line);border-radius:18px;padding:26px 20px 22px;background:#fff;display:flex;flex-direction:column;align-items:center;text-align:center;transition:transform .2s,box-shadow .2s;box-shadow:0 1px 3px rgba(0,0,0,0.03)}
.why:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,0.06)}
.why .ic{color:var(--blue);margin-bottom:12px;display:flex;justify-content:center;align-items:center;background:none!important;width:auto!important;height:auto!important;border-radius:0!important}
.why h3, .why h4{color:var(--navy);font-size:16px;font-weight:700;margin:0 0 8px;text-align:center}
.why p{color:var(--muted);font-size:13.5px;line-height:1.55;text-align:center;margin:0}
.chips{display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-top:12px}
.chips span{font-size:12px;background:var(--bg-2);color:var(--ink);padding:3px 12px;border-radius:999px;white-space:nowrap}

/* Journey */
.journey, .journey-section{background:#fff}
.jgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:22px}
.j{background:#fff;border-radius:14px;padding:16px 18px;border:1px solid var(--line)}
.j h3, .j h4{color:var(--navy);font-size:15px;font-weight:700}
.j p{color:var(--muted);font-size:14px;margin-top:4px}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:20px}
.stats div{text-align:center;background:var(--navy);color:#fff;border-radius:14px;padding:14px 6px}
.stats b{font-size:22px;display:block;line-height:1.3}
.stats span{font-size:13px;opacity:.85}

/* App Features */
.app-section{background:#fff;padding:60px 0;border-top:1px solid var(--line)}
.app-section .kicker{display:inline-block;text-align:start;margin:0 0 10px;width:fit-content;background:var(--sky-soft);color:#01659f;border-radius:999px;padding:4px 14px;font-size:12.5px;font-weight:600}
.app-section h2{text-align:start;font-size:28px;font-weight:700;color:var(--navy);margin:0 0 10px}
.feat-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-top:26px}
.f{background:#fff;border-radius:18px;padding:26px 16px 22px;border:1px solid var(--line);min-height:180px;display:flex;flex-direction:column;align-items:center;text-align:center;transition:transform .2s,box-shadow .2s;box-shadow:0 1px 3px rgba(0,0,0,0.03)}
.f:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,0.06)}
.f .ic{color:var(--blue);margin-bottom:14px;display:flex;justify-content:center;align-items:center;background:none!important;width:auto!important;height:auto!important;border-radius:0!important}
.f h3, .f h4{color:var(--navy);font-size:16px;font-weight:700;margin:0 0 8px;text-align:center}
.f p{color:var(--muted);font-size:13px;line-height:1.55;text-align:center;margin:0}
.f p b{color:var(--green);font-weight:700}

/* Reviews */
.reviews-section{background:var(--bg-2);padding:60px 0;border-top:1px solid var(--line)}
.rgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:22px}
.r{border:1px solid var(--line);border-radius:18px;padding:18px 20px;background:#fff;display:flex;flex-direction:column;justify-content:space-between}
.r q{font-size:14px;color:var(--ink);line-height:1.6;quotes:none}
.r .who{margin-top:14px;padding-top:10px;border-top:1px solid var(--line);display:flex;justify-content:flex-start;align-items:center;font-size:12px;gap:10px}
.r .review-person{display:flex;align-items:center;gap:10px;min-width:0}
.r .review-avatar{width:42px;height:42px;flex:0 0 42px;border-radius:50%;object-fit:cover;border:2px solid var(--sky-soft);background:var(--bg-2)}
.r .review-person-copy{display:flex;flex-direction:column;gap:3px;min-width:0}
.r .who b{color:var(--navy)}
.r .who .svc{font-size:12px;font-weight:600;color:#01659f;background:var(--sky-soft);padding:3px 12px;border-radius:999px;display:inline-block}
.reviews-dots{display:none}



/* FAQ */
.faq{max-width:760px;margin:24px auto 0}
.faq details{border:1px solid var(--line);border-radius:14px;margin-bottom:8px;background:#fff;padding:12px 18px}
.faq summary{font-weight:600;font-size:15px;color:var(--navy);cursor:pointer;list-style:none;min-height:48px;display:flex;align-items:center}
.faq summary::-webkit-details-marker{display:none}
.faq p{margin-top:8px;color:var(--muted);font-size:14px}

/* Final CTA */
.final{background:var(--navy);color:#fff;border-radius:20px;padding:32px 20px;text-align:center;margin-top:36px}
.final h2{color:#fff;font-size:24px}
.final .pts{margin-top:8px;font-size:14px;color:#ffffff;display:flex;flex-wrap:wrap;justify-content:center;gap:4px 16px}
.final .pts span{white-space:nowrap;color:#fff}
.final .stores{justify-content:center;margin-top:16px}
.final .store-badge-img{border:1px solid #fff;border-radius:8px}
.final .sb{border-color:#fff}
.final .contact-line{margin-top:16px;font-size:13.5px;color:#ffffff}
.final .contact-line a{color:#fff;text-decoration:underline;white-space:nowrap;font-weight:600;min-height:44px;display:inline-flex;align-items:center;padding:4px 8px}

/* Footer */
footer{background:#fff;border-top:1px solid var(--line);padding:44px 0 32px}
.fgrid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:32px}
.fgrid h5{font-size:14px;font-weight:600;color:var(--navy);margin-bottom:12px}
.fgrid ul{list-style:none}
.fgrid li{margin-bottom:8px;font-size:13px;color:var(--muted)}
.fgrid a:hover{color:var(--navy)}
.social{display:flex;gap:12px;margin-top:12px;align-items:center}
.social a{width:34px;height:34px;border-radius:8px;background:var(--bg-2);display:grid;place-items:center;color:var(--navy);font-size:16px;transition:all 0.2s}
.social a:hover{background:var(--navy);color:#fff}

/* Sticky Mobile CTA (Original Home Page Style) */
.sticky-mobile-cta{
  display:none;
  position:fixed;
  bottom:0;
  left:0;
  right:0;
  background:rgba(255,255,255,0.98);
  backdrop-filter:blur(14px);
  -webkit-backdrop-filter:blur(14px);
  border-top:1px solid #e2e8f0;
  padding:10px 18px;
  box-shadow:0 -4px 20px rgba(0,0,0,0.08);
  justify-content:space-between;
  align-items:center;
  z-index:9999;
}
.sticky-mobile-cta .cta-content{
  display:flex;
  flex-direction:column;
  text-align:start;
}
.sticky-mobile-cta .stars{
  color:#b45309;
  font-size:11px;
  letter-spacing:2px;
  margin-bottom:2px;
  line-height:1;
}
.sticky-mobile-cta-title{
  font-size:13.5px;
  font-weight:800;
  color:#0f172a;
  line-height:1.3;
}
.sticky-mobile-cta-btn{
  background:linear-gradient(135deg,#0369a1,#075985);
  color:#ffffff !important;
  padding:12px 22px;
  min-height:48px;
  border-radius:999px;
  font-weight:700;
  font-size:13.5px;
  text-decoration:none;
  box-shadow:0 4px 14px rgba(3,105,161,0.35);
  white-space:nowrap;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  transition:transform .2s ease;
}
.sticky-mobile-cta-btn:active{
  transform:scale(0.97);
}

/* Responsive Queries */
@media (max-width: 992px){
  header.site-header nav .links{display:none}
  header.site-header nav .ctas{display:none}
  .burger{display:grid}
  .hero-grid{grid-template-columns:1fr;text-align:center}
  .hero .lead,.facts{margin-inline:auto}
  .facts,.stores{justify-content:center}
  .proof{justify-content:center}
  .ow{grid-template-columns:1fr}
  .bags{grid-template-columns:repeat(2,1fr)}
  .why-grid{grid-template-columns:repeat(2,1fr)}
  .jgrid{grid-template-columns:repeat(2,1fr)}
  .feat-grid{grid-template-columns:repeat(3,1fr);gap:12px}
  .feat-grid .f:last-child{grid-column:auto}
  .rgrid{grid-template-columns:repeat(2,1fr)}
  .stats{grid-template-columns:repeat(2,1fr)}
  .fgrid{grid-template-columns:1fr 1fr}
}

@media (max-width: 600px){
  section{padding:40px 0}
  .hero{padding:84px 0 36px}
  h1{font-size:32px}
  h2{font-size:24px}

  .kicker.sa{font-size:12.5px;gap:8px;padding:5px 12px}
  .kicker.sa em{height:12px}

  /* Facts on mobile */
  .facts{
    display:flex !important;
    flex-direction:column !important;
    gap:8px !important;
    max-width:100% !important;
    margin-top:14px !important;
    text-align:start !important;
  }
  .facts span{
    font-size:13.5px !important;
    line-height:1.45 !important;
    background:none !important;
    border:none !important;
    padding:0 !important;
    box-shadow:none !important;
  }

  /* Stats bar on mobile */
  .stats-bar{
    display:flex !important;
    flex-direction:column !important;
    padding:4px 18px !important;
    border-radius:18px !important;
    margin-top:20px !important;
  }
  .stats-bar > div{
    flex-direction:row-reverse !important;
    justify-content:space-between !important;
    align-items:center !important;
    gap:12px !important;
    padding:13px 0 !important;
    border-inline-start:0 !important;
    border-top:1px solid var(--line) !important;
    text-align:start !important;
  }
  .stats-bar > div:first-child{border-top:0 !important}
  .stats-bar b{font-size:20px !important;letter-spacing:-.2px !important}
  .stats-bar span{font-size:13.5px !important;color:var(--ink) !important;white-space:nowrap !important}

  /* Hero phone on mobile */
  .hero-phone-mockup{width:230px;height:470px;border-radius:36px;border-width:7px;transform:none}
  .phone-screen{border-radius:29px}
  .hero-badge{display:none}

  .store-link{min-height:48px;display:inline-flex;align-items:center;justify-content:center}
  .store-badge-img{height:46px !important}

  /* Bags 2 per row on mobile */
  .bags{
    grid-template-columns:repeat(2, 1fr) !important;
    gap:10px !important;
  }
  .bag{
    padding:14px 10px !important;
    border-radius:14px !important;
  }
  .bag .tag{
    top:-9px !important;
    inset-inline-end:8px !important;
    font-size:10.5px !important;
    padding:2px 7px !important;
  }
  .bag h3, .bag h4{
    font-size:13.5px !important;
    line-height:1.3 !important;
  }
  .bag .qty{
    font-size:12px !important;
    margin-top:2px !important;
  }
  .bag .price{
    font-size:18px !important;
    margin-top:8px !important;
  }
  .bag .price small{
    font-size:11.5px !important;
  }
  .bag .ex{
    font-size:11.5px !important;
    margin-top:4px !important;
    line-height:1.3 !important;
  }

  /* Why Us 2 per row on mobile */
  .why-grid{
    grid-template-columns:repeat(2, 1fr) !important;
    gap:10px !important;
  }
  .why{
    padding:14px 12px !important;
    border-radius:14px !important;
  }
  .why .ic, .f .ic{
    width:auto !important;
    height:auto !important;
    font-size:inherit !important;
    margin-bottom:8px !important;
  }
  .why .ic svg.hi, .f .ic svg.hi{
    width:24px !important;
    height:24px !important;
  }
  .why h3, .why h4{
    font-size:13.5px !important;
    line-height:1.35 !important;
  }
  .why p{
    font-size:12px !important;
    line-height:1.45 !important;
    margin-top:4px !important;
  }
  .chips{
    gap:4px !important;
    margin-top:6px !important;
  }
  .chips span{
    font-size:10.5px !important;
    padding:2px 6px !important;
  }

  /* Journey steps 2 per row on mobile */
  .jgrid{
    grid-template-columns:repeat(2, 1fr) !important;
    gap:10px !important;
  }
  .j{
    padding:14px 12px !important;
    border-radius:14px !important;
  }
  .j h3, .j h4{
    font-size:13.5px !important;
    line-height:1.35 !important;
  }
  .j p{
    font-size:12px !important;
    line-height:1.45 !important;
    margin-top:4px !important;
  }

  .feat-grid{grid-template-columns:repeat(2,1fr);gap:10px}
  .feat-grid .f:last-child{grid-column:span 2}

  /* Reviews slider on mobile */
  .rgrid{
    display:flex !important;
    overflow-x:auto !important;
    scroll-snap-type:x mandatory !important;
    gap:14px !important;
    padding:10px 4px 14px !important;
    scrollbar-width:none !important;
    -ms-overflow-style:none !important;
    -webkit-overflow-scrolling:touch !important;
  }
  .rgrid::-webkit-scrollbar{display:none}
  .rgrid .r{
    flex:0 0 86% !important;
    min-width:86% !important;
    scroll-snap-align:center !important;
    box-shadow:0 4px 14px rgba(0,0,0,0.04) !important;
  }
  .reviews-dots{
    display:flex !important;
    justify-content:center !important;
    align-items:center !important;
    gap:4px !important;
    margin-top:12px !important;
  }
  .reviews-dots .dot{
    position:relative;
    width:44px;
    height:44px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:transparent !important;
    border:none;
    padding:0;
    margin:0;
    outline:none;
    cursor:pointer;
    -webkit-tap-highlight-color:transparent;
  }
  .reviews-dots .dot::before{
    content:"";
    display:block;
    width:8px;
    height:8px;
    border-radius:999px;
    background:#CBD5E1;
    transition:all .25s ease;
  }
  .reviews-dots .dot.active::before{
    width:22px;
    background:var(--blue);
  }

  /* Final CTA on mobile */
  .final{padding:26px 16px;border-radius:18px}
  .final h2{font-size:18px !important}
  .final .pts{font-size:13px;gap:6px 12px}
  .fgrid{grid-template-columns:1fr}
}

@media (max-width: 768px){
  .sticky-mobile-cta{display:flex !important}
  @if($homeSectionText('home-mobile-cta', 'small_title'))
  body{padding-bottom:72px !important}
  @endif
}
</style>
</head>
<body>
@include('layouts.partials.gtm-noscript')

  <!-- Skip Link for Accessibility -->
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-[9999] focus:bg-[#01659f] focus:text-white focus:px-4 focus:py-2 focus:rounded-lg focus:shadow-lg focus:outline-none">
    {{ $isRtl ? 'تخطي إلى المحتوى الرئيسي' : 'Skip to main content' }}
  </a>

  <!-- Original Home Page Navbar -->
  @include('layouts.partials.navbar')

  <main id="main-content">

  @php
    $heroStats = $homeItems(['home-hero-stat'])->filter(fn ($stat) => filled($stat->translate($lang, false)?->small_title));
    $orders = $homeItems(['home-order-item']);
    $whyItems = $homeItems(['home-why-item']);
    $journey = $homeItems(['home-journey-item']);
    $stats = $homeItems(['home-stat-item', 'home-duration-stat'])->filter(fn ($stat) => $stat->template === 'home-duration-stat' || filled($stat->translate($lang, false)?->small_title));
    $features = $homeItems(['home-app-item']);
  @endphp
  <!-- Hero Section -->
  <section class="hero" id="home">
    <div class="wrap hero-grid">
      <div>
        <!-- Platform Badge (Kicker) -->
        @php
          $hasIntro = $sections->contains('template', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE);
          $heroCopy = $homeCopy($hasIntro ? \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE : 'hero');
          $heroHeading = $heroCopy?->title;
          $heroSubtitle = $heroCopy?->small_title;
        @endphp
@if(filled($heroSubtitle))
        <div class="sa-wrap">
          <span class="kicker sa">
            <i></i>
            <b>{{ $isRtl ? 'كلين ستيشن' : 'Clean Station' }}</b>
            <em></em>
            {{ $heroSubtitle }}
          </span>
        </div>
@endif

        @if(filled($heroHeading))
          <h1>{{ $heroHeading }}</h1>
        @endif
        @if(HomepageSectionCopy::hasDescription($heroCopy?->description))
          <p class="lead">{!! $hasIntro ? nl2br(e($heroCopy->description)) : $heroCopy->description !!}</p>
        @endif
        @php($facts = $homeItems(['home-hero-fact'])->reject(fn ($fact) => $freeDeliveryMin === null && str_contains($fact->translate($lang, false)->title, ':free_delivery')))
        @if($facts->isNotEmpty())
          <div class="facts">
            @foreach($facts as $fact)
              <span>{{ str_replace(':free_delivery', (string) $freeDeliveryMin, $fact->translate($lang, false)->title) }}</span>
            @endforeach
          </div>
        @endif

        <!-- Official App Store & Google Play Badges -->
        <div class="stores">
          <a href="{{ $gPlayLink }}" data-app-cta data-store="android" data-placement="home_store_badge" target="_blank" rel="noopener" class="store-link" aria-label="Google Play">
            <img src="{{ asset($isRtl ? 'assets/store-badges/google-play-ar.png' : 'assets/store-badges/google-play.svg') }}" @if($isRtl) srcset="{{ asset('assets/store-badges/google-play-ar-164.webp') }} 1x, {{ asset('assets/store-badges/google-play-ar-328.webp') }} 2x, {{ asset('assets/store-badges/google-play-ar.png') }} 3x" @endif alt="Google Play" class="store-badge-img" width="161" height="48" fetchpriority="high" decoding="async">
          </a>
          <a href="{{ $appStoreLink }}" data-app-cta data-store="ios" data-placement="home_store_badge" target="_blank" rel="noopener" class="store-link" aria-label="App Store">
            <img src="{{ asset($isRtl ? 'assets/store-badges/app-store-ar.svg' : 'assets/store-badges/app-store.svg') }}" alt="App Store" class="store-badge-img" width="144" height="48" fetchpriority="high" decoding="async">
          </a>
        </div>
      </div>

      <!-- Hero App Preview in Realistic Smartphone Mockup Chassis -->
      <div class="hero-phone-wrapper">
        <div class="hero-phone-mockup">
          <div class="phone-dynamic-island"></div>
          <div class="phone-screen">
            @if(!empty($heroImageUrl))
              <img src="{{ $heroResponsive['src'] ?? $heroImageUrl }}"
                   @if(!empty($heroResponsive['srcset'])) srcset="{{ $heroResponsive['srcset'] }}" sizes="{{ $heroSizes }}" @endif
                   width="265" height="510"
                   fetchpriority="high" loading="eager" decoding="async"
                   onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('assets/images/app-screen.png') }}';"
                   alt="{{ $isRtl ? 'تطبيق كلين ستيشن' : 'Clean Station App' }}">
            @else
              <img src="{{ asset('assets/images/app-screen.png') }}" width="265" height="510" fetchpriority="high" loading="eager" decoding="async" alt="{{ $isRtl ? 'تطبيق كلين ستيشن' : 'Clean Station App' }}">
            @endif
          </div>
        </div>
      </div>

      <!-- Stats Bar (Downloads, Support + Quality Indicators) -->
@if($heroStats->isNotEmpty())
      <div class="stats-bar">

          @foreach($heroStats as $stat)
            <div><b>{{ $stat->translate($lang, false)?->small_title }}</b><span>{{ $stat->translate($lang, false)?->title }}</span></div>
          @endforeach

      </div>
@endif
    </div>
  </section>

  <!-- Two Ways to Order (Order Widget) -->
@if($orders->isNotEmpty())
  <section class="ow-section" id="order-modes">
    <div class="wrap">
      @if($heading = $homeSectionText('order-modes', 'title'))<h2>{{ $heading }}</h2>@endif
      @if($description = $homeSectionText('order-modes', 'description'))<div class="sub">{!! $description !!}</div>@endif
      <div class="ow">

          @foreach($orders as $orderCard)
            @php($orderCopy = $orderCard->translate($lang, false))
            <div class="card">
              <h3><span>{{ $orderCopy?->title }}</span>@if(filled($orderCopy->small_title))<small>{{ $orderCopy?->small_title }}</small>@endif</h3>
@if(HomepageSectionCopy::hasDescription($orderCopy?->description))
              <p class="desc">{{ strip_tags($orderCopy?->description ?? '') }}</p>
@endif
              @if(filled($orderCopy?->link_text)) <p class="fit">{{ $orderCopy->link_text }}</p> @endif
              @if(filled($orderCopy?->steps_text))
                <div class="steps">
                  @foreach(explode('|', $orderCopy->steps_text) as $orderStep)
                    @if(trim($orderStep) !== '') <span>{{ trim($orderStep) }}</span> @endif
                  @endforeach
                </div>
              @endif
            </div>
          @endforeach

      </div>
      @if($note = $homeSectionText('order-modes', 'small_title'))<p class="same-price">{{ $note }}</p>@endif
    </div>
  </section>
@endif

  <!-- Prices Section (Economy Bags + Per Piece) -->
  @if(count($bags) || count($sampleProducts) || $homeCopy('pricing') || $homeCopy('home-pricing-copy') || $freeDeliveryMin !== null)
  <section class="pricing-section" id="pricing">
    <div class="wrap">
      @if($subtitle = $homeSectionText('pricing', 'small_title'))<span class="kicker">{{ $subtitle }}</span>@endif
@if($heading = $homeSectionText('pricing', 'title'))
      <h2>{{ $heading }}</h2>
@endif
      @if($description = $homeSectionText('pricing', 'description'))<div class="sub">{!! $description !!}</div>@endif

      <!-- Dynamic Bags from Backend -->
      @if(count($bags))
      <div class="bags">
        @foreach($bags as $bag)
          <?php
            [$bagTitle, $legacyCapacity] = \App\Support\WebsiteBagPrices::titleAndCapacity($bag->translate($lang)?->name ?? $bag->name);
            $bagOptions = \App\Support\WebsiteBagPrices::options($bag, $extraPrices);
          ?>
          <div class="bag">
            @if($bag->id == ($mostOrderedBagId ?? null))
              <span class="tag">{{ $isRtl ? 'الأكثر طلباً' : 'Most popular' }}</span>
            @endif
            <h3>{{ $bagTitle }}</h3>
            @include('landing.partials.bag-options', ['bagLayout' => 'home'])
          </div>
        @endforeach
      </div>
      @endif

      <!-- Dynamic Per-Piece Table from Backend (5 Sample Items) -->
      @if(count($sampleProducts) || $homeSectionText('home-pricing-copy', 'small_title') || $homeSectionText('home-pricing-copy', 'description'))
      <div class="ptbl">
@if($homeSectionText('home-pricing-copy', 'small_title') || $homeSectionText('home-pricing-copy', 'description'))
        <div class="cap">
          @if($caption = $homeSectionText('home-pricing-copy', 'small_title'))<span>{{ $caption }}</span>@endif
@if($homeSectionText('home-pricing-copy', 'description'))
          <a href="{{ route('pricing') }}"><span>{{ HomepageSectionCopy::priceTableLinkLabel($lang, $homeCopy('home-pricing-copy')?->description) }}</span><span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span></a>
@endif
        </div>
@endif
@if(count($sampleProducts))
        <table aria-label="{{ $isRtl ? 'جدول عينات أسعار القطع' : 'Sample per-item pricing table' }}">
          <thead>
            <tr>
              <th scope="col">{{ $isRtl ? 'القطعة' : 'Item' }}</th>
              <th scope="col">{{ $isRtl ? 'غسيل وكوي' : 'Wash & iron' }}</th>
              <th scope="col">{{ $isRtl ? 'كوي فقط' : 'Iron only' }}</th>
              <th scope="col">{{ $isRtl ? 'دراي كلين' : 'Dry clean' }}</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sampleProducts as $sp): ?>
              <tr>
                <td>{{ $isRtl ? $sp['name_ar'] : $sp['name_en'] }}</td>
                <td>
                  @if($sp['wash_iron'] !== null)
                    @if($isRtl) {{ $sp['wash_iron'] }} <span class="unit">ريال</span> @else <span class="unit">SAR</span> {{ $sp['wash_iron'] }} @endif
                  @else
                    —
                  @endif
                </td>
                <td>
                  @if($sp['iron_only'] !== null)
                    @if($isRtl) {{ $sp['iron_only'] }} <span class="unit">ريال</span> @else <span class="unit">SAR</span> {{ $sp['iron_only'] }} @endif
                  @else
                    —
                  @endif
                </td>
                <td>
                  @if($sp['dry_clean'] !== null)
                    @if($isRtl) {{ $sp['dry_clean'] }} <span class="unit">ريال</span> @else <span class="unit">SAR</span> {{ $sp['dry_clean'] }} @endif
                  @else
                    —
                  @endif
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
@endif
      </div>
      @endif
      <p class="foot-info">
        <span>{{ $isRtl ? 'الطلب من تطبيق كلين ستيشن' : 'Order in the Clean Station app' }}</span>
        @if($freeDeliveryMin !== null)<span>{{ $isRtl ? "توصيل مجاني للطلبات بـ{$freeDeliveryMin} ريال وما فوق" : "Free delivery on orders of SAR {$freeDeliveryMin} and above" }}</span>@endif
        <a href="{{ route('services.single', ['slug' => 'dry-cleaning']) }}">{{ $isRtl ? 'تنظيف جاف بالرياض' : 'Dry cleaning in Riyadh' }}</a>
        <a href="{{ $appStoreLink }}" data-app-cta data-store="ios" data-placement="home_inline_cta" target="_blank" rel="noopener">{{ $isRtl ? 'حمّل التطبيق' : 'Download the app' }}</a>
      </p>
    </div>
  </section>

  @endif
  <!-- Why Clean Station? -->
@if($whyItems->isNotEmpty())
  <section class="why-section" id="why-us">
    <div class="wrap">
      <div>
@if($heading = $homeSectionText('why-us', 'small_title'))
        <span class="kicker">{{ $heading }}</span>
@endif
@if($heading = $homeSectionText('why-us', 'title'))
        <h2>{{ $heading }}</h2>
@endif
        @if($description = $homeSectionText('why-us', 'description'))<div class="sub">{!! $description !!}</div>@endif
      </div>
      <div class="why-grid">

          @foreach($whyItems as $card)
            <div class="why">
              <div class="ic"><i class="{{ $card->icon_class ?: 'fa-solid fa-check' }}" aria-hidden="true"></i></div>
              <h3>{{ $card->translate($lang, false)?->title }}</h3>
@if(HomepageSectionCopy::hasDescription($card->translate($lang, false)?->description))
              <p>{{ strip_tags($card->translate($lang, false)?->description ?? '') }}</p>
@endif
              @if(filled($card->translate($lang, false)?->small_title))
                <div class="chips">
                  @foreach(explode('|', $card->translate($lang, false)->small_title) as $chip)
                    @if(trim($chip) !== '') <span>{{ trim($chip) }}</span> @endif
                  @endforeach
                </div>
              @endif
            </div>
          @endforeach

      </div>
    </div>
  </section>
@endif

  <!-- Laundry Journey (6 Steps + Counters) -->
@if($journey->isNotEmpty() || $stats->isNotEmpty())
  <section class="journey journey-section" id="services">
    <div class="wrap">
@if($heading = $homeSectionText('services', 'small_title'))
      <span class="kicker">{{ $heading }}</span>
@endif
@if($heading = $homeSectionText('services', 'title'))
      <h2>{{ $heading }}</h2>
@endif
      @if($description = $homeSectionText('services', 'description'))<div class="sub">{!! $description !!}</div>@endif
@if($journey->isNotEmpty())
      <div class="jgrid">

          @foreach($journey as $journeyItem)
            <div class="j">
              <h3>{{ $loop->iteration }} · {{ $journeyItem->translate($lang, false)?->title }}</h3>
@if(HomepageSectionCopy::hasDescription($journeyItem->translate($lang, false)?->description))
              <p>{{ strip_tags($journeyItem->translate($lang, false)?->description ?? '') }}</p>
@endif
            </div>
          @endforeach

      </div>
@endif

      <!-- Stats -->
@if($stats->isNotEmpty())
      <div class="stats">

          @foreach($stats as $stat)
            <div>
              <b>{{ $stat->template === 'home-duration-stat' ? \App\Support\WebsiteTiming::clothes($isRtl ? 'ar' : 'en') : $stat->translate($lang, false)?->small_title }}</b>
              <span>{{ $stat->translate($lang, false)?->title }}</span>
            </div>
          @endforeach

      </div>
@endif
    </div>
  </section>
@endif

  <!-- App Features -->
@if($features->isNotEmpty())
  <section class="app-section" id="app">
    <div class="wrap">
      <div>
@if($heading = $homeSectionText('app-features', 'small_title'))
        <span class="kicker">{{ $heading }}</span>
@endif
@if($heading = $homeSectionText('app-features', 'title'))
        <h2>{{ $heading }}</h2>
@endif
        @if($description = $homeSectionText('app-features', 'description'))<div class="sub">{!! $description !!}</div>@endif
      </div>
      <div class="feat-grid">

          @foreach($features as $card)
            <div class="f">
              <div class="ic"><i class="{{ $card->icon_class ?: 'fa-solid fa-star' }}" aria-hidden="true"></i></div>
              <h3>{{ $card->translate($lang, false)?->title }}</h3>
@if(HomepageSectionCopy::hasDescription($card->translate($lang, false)?->description))
              <p>{{ strip_tags($card->translate($lang, false)?->description ?? '') }}</p>
@endif
            </div>
          @endforeach

      </div>
      <div class="stores" style="justify-content:center;margin-top:28px">
        <a href="{{ $gPlayLink }}" data-app-cta data-store="android" data-placement="home_store_badge" target="_blank" rel="noopener" class="store-link" aria-label="Google Play">
          <img src="{{ asset($isRtl ? 'assets/store-badges/google-play-ar.png' : 'assets/store-badges/google-play.svg') }}" @if($isRtl) srcset="{{ asset('assets/store-badges/google-play-ar-164.webp') }} 1x, {{ asset('assets/store-badges/google-play-ar-328.webp') }} 2x, {{ asset('assets/store-badges/google-play-ar.png') }} 3x" @endif alt="Google Play" class="store-badge-img" width="161" height="48" loading="lazy" decoding="async">
        </a>
        <a href="{{ $appStoreLink }}" data-app-cta data-store="ios" data-placement="home_store_badge" target="_blank" rel="noopener" class="store-link" aria-label="App Store">
          <img src="{{ asset($isRtl ? 'assets/store-badges/app-store-ar.svg' : 'assets/store-badges/app-store.svg') }}" alt="App Store" class="store-badge-img" width="144" height="48" loading="lazy" decoding="async">
        </a>
      </div>
    </div>
  </section>
@endif

  <!-- Customer Reviews -->
  <?php if ($testimonials->isNotEmpty()) { ?>
  <section class="reviews-section">
    <div class="wrap">
@if($heading = $homeSectionText('testimonials', 'small_title'))
      <span class="kicker">{{ $heading }}</span>
@endif
@if($heading = $homeSectionText('testimonials', 'title'))
      <h2>{{ $heading }}</h2>
@endif
      @if($description = $homeSectionText('testimonials', 'description'))<div class="sub">{!! $description !!}</div>@endif
      <div class="rgrid" id="reviewsSlider">
        <?php foreach ($testimonials as $testimonial) { ?>
          <?php
            $testimonialTranslation = $testimonial->translate($lang, false);
            $testimonialName = $testimonialTranslation->name;
            $testimonialBody = $testimonialTranslation->body;
            $testimonialLabel = $testimonialTranslation?->title;
          ?>
          <?php if (filled($testimonialBody)) { ?>
            <article class="r">
              <div>
                <q><?= e($testimonialBody) ?></q>
              </div>
              <div class="who">
                <div class="review-person">
                  <?php if (filled($testimonial->avatar)) { ?><img class="review-avatar" src="<?= e($testimonial->image_url) ?>" alt="<?= e($testimonialName) ?>" loading="lazy" decoding="async"><?php } ?>
                  <div class="review-person-copy">
                    <b><?= e($testimonialName) ?></b>
                    <?php if (filled($testimonialLabel)) { ?><span class="svc"><?= e($testimonialLabel) ?></span><?php } ?>
                  </div>
                </div>
              </div>
            </article>
          <?php } ?>
        <?php } ?>
      </div>
      <div class="reviews-dots" id="reviewsDots"></div>
    </div>
  </section>
  <?php } ?>

  <!-- FAQ & Final Call to Action -->
  @php($closingCopy = $homeCopy('home-closing-cta'))
@if($homeFaqs || filled($closingCopy?->title))
  <section id="faq">
    <div class="wrap">
@if($homeFaqs)
@if($heading = $homeSectionText('faq', 'title'))
      <h2 style="text-align:center">{{ $heading }}</h2>
@endif
      <div class="faq">
        @foreach($homeFaqs as $faq)
          <details @if($loop->first) open @endif>
            <summary>{{ $faq['q'] }}</summary>
            <p>{{ $faq['a'] }}</p>
          </details>
        @endforeach
      </div>
@endif

      <!-- Final Banner -->

      @php($closingContact = json_decode($closingCopy?->steps_text ?? '', true))
      @php($closingContact = is_array($closingContact) ? $closingContact : [])
@if(filled($closingCopy?->title))
      <div class="final">
        <h2>{{ $closingCopy->title }}</h2>
        <div class="pts">
          @if(filled($closingCopy->small_title))<span>{{ $closingCopy->small_title }}</span>@endif
          @if(filled($closingCopy->description))<span>{{ $closingCopy->description }}</span>@endif
          @php($closingDeliveryText = $closingCopy->link_text)
          @if(filled($closingDeliveryText) && ($freeDeliveryMin !== null || !str_contains($closingDeliveryText, ':free_delivery')))
            <span>{{ str_replace(':free_delivery', (string) $freeDeliveryMin, $closingDeliveryText) }}</span>
          @endif
        </div>
        <div class="stores" style="justify-content:center">
          <a href="{{ $appStoreLink }}" data-app-cta data-store="ios" data-placement="home_store_badge" target="_blank" rel="noopener" class="store-link" aria-label="App Store">
            <img src="{{ asset($isRtl ? 'assets/store-badges/app-store-ar.svg' : 'assets/store-badges/app-store.svg') }}" alt="App Store" class="store-badge-img" width="144" height="48" loading="lazy" decoding="async">
          </a>
          <a href="{{ $gPlayLink }}" data-app-cta data-store="android" data-placement="home_store_badge" target="_blank" rel="noopener" class="store-link" aria-label="Google Play">
            <img src="{{ asset($isRtl ? 'assets/store-badges/google-play-ar.png' : 'assets/store-badges/google-play.svg') }}" @if($isRtl) srcset="{{ asset('assets/store-badges/google-play-ar-164.webp') }} 1x, {{ asset('assets/store-badges/google-play-ar-328.webp') }} 2x, {{ asset('assets/store-badges/google-play-ar.png') }} 3x" @endif alt="Google Play" class="store-badge-img" width="161" height="48" loading="lazy" decoding="async">
          </a>
        </div>
@if(filled($closingContact['link'] ?? null))
        <p class="contact-line">
          {{ $closingContact['prompt'] ?? '' }}
          <a href="https://wa.me/{{ $whatsappPhone }}?text={{ urlencode($isRtl ? 'استفسار عن خدمة كلين ستيشن' : 'Enquiry about Clean Station services') }}" target="_blank" rel="noopener">
            {{ $closingContact['link'] }}
          </a>
        </p>
@endif
      </div>
@endif
    </div>
  </section>
@endif




  </main>

  <!-- Original Home Page Footer -->
  @include('layouts.partials.footer')

  <!-- Sticky Mobile CTA (Original Home Page Style) -->
@if($homeSectionText('home-mobile-cta', 'small_title'))
  <div id="smart-mobile-cta" class="sticky-mobile-cta">
@if($homeSectionText('home-mobile-cta', 'title'))
    <div class="cta-content">
      <div class="stars" aria-hidden="true">★ ★ ★ ★ ★</div>
      <div class="sticky-mobile-cta-title">
        {{ $homeSectionText('home-mobile-cta', 'title') }}
      </div>
    </div>
@endif
    <a href="{{ $appStoreLink }}" data-app-cta data-store="ios" data-placement="mobile_sticky" target="_blank" rel="noopener" class="sticky-mobile-cta-btn">
      {{ $homeSectionText('home-mobile-cta', 'small_title') }}
    </a>
  </div>
@endif

  <!-- Reviews Slider Dots Script -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var slider = document.getElementById('reviewsSlider');
      var dotsContainer = document.getElementById('reviewsDots');
      if (slider && dotsContainer) {
        var cards = slider.querySelectorAll('.r');
        dotsContainer.innerHTML = '';
        cards.forEach(function(card, index) {
          var dot = document.createElement('button');
          dot.type = 'button';
          dot.className = 'dot' + (index === 0 ? ' active' : '');
          dot.setAttribute('aria-label', (document.documentElement.lang === 'ar' ? 'الانتقال إلى الرأي ' : 'Go to review ') + (index + 1));
          dot.addEventListener('click', function() {
            card.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
          });
          dotsContainer.appendChild(dot);
        });

        var scrollTimer;
        slider.addEventListener('scroll', function() {
          clearTimeout(scrollTimer);
          scrollTimer = setTimeout(function() {
            var sliderRect = slider.getBoundingClientRect();
            var sliderCenter = sliderRect.left + sliderRect.width / 2;
            var closestIndex = 0;
            var minDiff = Infinity;
            cards.forEach(function(card, i) {
              var cardRect = card.getBoundingClientRect();
              var cardCenter = cardRect.left + cardRect.width / 2;
              var diff = Math.abs(sliderCenter - cardCenter);
              if (diff < minDiff) {
                minDiff = diff;
                closestIndex = i;
              }
            });
            var dots = dotsContainer.querySelectorAll('.dot');
            dots.forEach(function(d, idx) {
              d.classList.toggle('active', idx === closestIndex);
            });
          }, 40);
        }, { passive: true });
      }
    });
  </script>

    <script src="{{ asset('assets/js/site-tracking.js') }}?v=20261226-1" defer></script>
</body>
</html>
