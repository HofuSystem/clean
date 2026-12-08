<?php

namespace Tests\Feature\Audit;

use App\Http\Middleware\RedirectLegacyUrls;
use Illuminate\Http\Request;
use Tests\Support\IsolatedAuditTestCase;

class SeoLegacyRedirectTest extends IsolatedAuditTestCase
{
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
