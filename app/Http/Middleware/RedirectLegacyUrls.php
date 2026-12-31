<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectLegacyUrls
{
    public const RETIRED_HOSTS = ['test.cleanstation.app', 'www.test.cleanstation.app'];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $path = $request->path(); // e.g. "ar/about-us" or "public/ar/services"
        $read = $request->isMethod('GET') || $request->isMethod('HEAD');
        // Resolve the public root before session or browser language negotiation.
        if ($read && $path === '/' && in_array($request->getHost(), ['cleanstation.app', 'www.cleanstation.app'], true)) {
            $query = (string) $request->server->get('QUERY_STRING', '');

            return redirect()->away('https://cleanstation.app/ar'.($query !== '' ? '?'.$query : ''), 301);
        }

        if ($read && in_array($request->getHost(), self::RETIRED_HOSTS, true)) {
            // Only move verified equivalents. Never forward test query parameters.
            if (in_array($path, ['/', 'ar', 'en', 'ar/terms', 'ar/faq', 'ar/blogs/separate-laundry-service-saudi-arabia'], true)) {
                return redirect()->away('https://cleanstation.app/'.($path === '/' ? 'ar' : $path), 301);
            }

            if (in_array($path, ['en/blogs/air-conditioner-cleaning-importance', 'ar/blogs/best-underground-water-tank-cleaning-company'], true)) {
                return response('Gone', 410);
            }
        }
        
        $newPath = $path;
        $modified = $read
            && str_ends_with($request->getPathInfo(), '/')
            && preg_match('#^(ar|en)(?:$|/(?:services|pricing|riyadh|blogs|b2b|why-us|faq|app-features|contact-us|gifts|privacy|terms)(?:/|$))#', $path);
        
        // 1. Remove .html
        if (str_ends_with($newPath, '.html')) {
            $newPath = preg_replace('/\.html$/', '', $newPath);
            $modified = true;
        }
        
        // 2. Remove public/
        if (str_starts_with($newPath, 'public/')) {
            $newPath = preg_replace('/^public\//', '', $newPath);
            $modified = true;
        }
        
        if ($read && in_array($request->getHost(), ['cleanstation.app', 'www.cleanstation.app'], true)
            && preg_match('#^(?:(ar|en)/)?(blog|blog/dry-cleaning-riyadh|(?:services|locations/riyadh)/(?:car-wash|mobile-car-wash|home-cleaning|house-cleaning))$#i', $newPath, $match)) {
            $locale = strtolower($match[1] ?: 'ar');
            $destination = match (strtolower($match[2])) {
                'blog' => 'blogs',
                'blog/dry-cleaning-riyadh' => 'services/dry-cleaning',
                'services/home-cleaning', 'services/house-cleaning',
                'locations/riyadh/home-cleaning', 'locations/riyadh/house-cleaning' => 'services/carpet-upholstery-cleaning',
                default => 'services/wash-and-iron',
            };
            $query = (string) $request->server->get('QUERY_STRING', '');

            return redirect()->away("https://cleanstation.app/$locale/$destination".($query !== '' ? '?'.$query : ''), 301);
        }

        // 3. Legacy map from the brief
        $legacyMap = [
            'land' => 'ar',
            'ar/land' => 'ar',
            'en/land' => 'en',
            'ar/services/mens-laundry' => 'ar/services/wash-and-iron',
            'en/services/mens-laundry' => 'en/services/wash-and-iron',
            'ar/services/womens-laundry' => 'ar/services/wash-and-iron',
            'en/services/womens-laundry' => 'en/services/wash-and-iron',
            'ar/services/medical-military' => 'ar/b2b',
            'en/services/medical-military' => 'en/b2b',
            'ar/services/carpets-furnishings' => 'ar/services/carpet-upholstery-cleaning',
            'en/services/carpets-furnishings' => 'en/services/carpet-upholstery-cleaning',
            'ar/about-us' => 'ar/why-us',
            'en/about-us' => 'en/why-us',
        ];
        
        if (isset($legacyMap[$newPath])) {
            $newPath = $legacyMap[$newPath];
            $modified = true;
        }
        
        if ($modified) {
            $queryString = $request->getQueryString();
            $targetUrl = url($newPath === '/' ? '' : $newPath) . ($queryString ? '?' . $queryString : '');
            
            return redirect()->to($targetUrl, 301);
        }

        return $next($request);
    }
}
