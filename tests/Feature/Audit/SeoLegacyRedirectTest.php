<?php

namespace Tests\Feature\Audit;

use App\Http\Middleware\RedirectLegacyUrls;
use Illuminate\Http\Request;
use Tests\Support\IsolatedAuditTestCase;

class SeoLegacyRedirectTest extends IsolatedAuditTestCase
{
    public function test_public_root_always_redirects_to_arabic_before_locale_negotiation(): void
    {
        foreach (['en-US', 'ar-SA', ''] as $language) {
            $this->withSession(['locale' => 'en'])
                ->get('https://cleanstation.app/', ['Accept-Language' => $language])
                ->assertStatus(301)->assertRedirect('https://cleanstation.app/ar');
        }

        $query = '?utm_source=email&tag=a&tag=b%2Bc';
        $this->call('HEAD', 'https://www.cleanstation.app/'.$query)
            ->assertStatus(301)->assertRedirect('https://cleanstation.app/ar'.$query);

        $middleware = new RedirectLegacyUrls();
        foreach (['https://cleanstation.app/en', 'https://cleanstation.app/ar', 'https://crm.cleanstation.app/'] as $url) {
            $this->assertSame(200, $middleware->handle(Request::create($url), fn () => response('ok'))->getStatusCode());
        }
        $this->assertSame(200, $middleware->handle(Request::create('https://cleanstation.app/', 'POST'), fn () => response('ok'))->getStatusCode());
    }

    public function test_retired_hosts_move_only_verified_pages_and_drop_query_strings(): void
    {
        $middleware = new RedirectLegacyUrls();
        $next = fn () => response('untouched');
        foreach (['http://www.test.cleanstation.app', 'https://test.cleanstation.app'] as $origin) {
            foreach (['/', '/ar', '/en', '/ar/terms', '/ar/faq', '/ar/blogs/separate-laundry-service-saudi-arabia'] as $path) {
                foreach (['GET', 'HEAD'] as $method) {
                    $response = $middleware->handle(Request::create($origin.$path.'?token=private', $method), $next);
                    $this->assertSame(301, $response->getStatusCode());
                    $this->assertSame('https://cleanstation.app'.($path === '/' ? '/ar' : $path), $response->headers->get('Location'));
                }
            }
            foreach (['/en/blogs/air-conditioner-cleaning-importance', '/ar/blogs/best-underground-water-tank-cleaning-company'] as $path) {
                $this->assertSame(410, $middleware->handle(Request::create($origin.$path), $next)->getStatusCode());
                $this->assertSame(200, $middleware->handle(Request::create('https://cleanstation.app'.$path), $next)->getStatusCode());
            }
            $this->assertSame(200, $middleware->handle(Request::create($origin.'/ar/faq', 'POST'), $next)->getStatusCode());
            $this->assertSame(200, $middleware->handle(Request::create($origin.'/.well-known/acme-challenge/check'), $next)->getStatusCode());
        }
        foreach (['cleanstation.app', 'crm.cleanstation.app', 'other.test.cleanstation.app'] as $host) {
            $this->assertSame(200, $middleware->handle(Request::create("https://$host/ar/faq"), $next)->getStatusCode());
        }
    }

    public function test_localized_legacy_urls_redirect_once_to_the_matching_language(): void
    {
        config(['app.url' => 'https://cleanstation.app']);
        $middleware = new RedirectLegacyUrls();
        foreach ([
            '/ar/services/mens-laundry' => '/ar/services/wash-and-iron',
            '/en/services/mens-laundry' => '/en/services/wash-and-iron',
            '/ar/about-us' => '/ar/why-us',
            '/en/about-us' => '/en/why-us',
            '/public/en/services/carpets-furnishings.html' => '/en/services/carpet-upholstery-cleaning',
            '/en/pricing/' => '/en/pricing',
            '/ar/services/mens-laundry/' => '/ar/services/wash-and-iron',
        ] as $source => $target) {
            $request = Request::create('https://cleanstation.app'.$source.'?utm_source=test');
            $response = $middleware->handle($request, fn () => response('no redirect'));
            $this->assertSame(301, $response->getStatusCode());
            $this->assertSame($target, parse_url($response->headers->get('Location'), PHP_URL_PATH));
            $this->assertSame('utm_source=test', parse_url($response->headers->get('Location'), PHP_URL_QUERY));
            $destination = $middleware->handle(Request::create('https://cleanstation.app'.$target), fn () => response('no redirect'));
            $this->assertSame(200, $destination->getStatusCode());
        }
    }
}
