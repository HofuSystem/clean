<?php

use App\Http\Controllers\PageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

// Redirect legacy public-prefixed URLs to the localized canonical routes.
Route::get('/public/{locale}/{path?}', function (string $locale, ?string $path = null) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);

    return redirect('/' . $locale . ($path ? '/' . ltrim($path, '/') : ''), 301);
})->where(['locale' => 'ar|en', 'path' => '.*']);
Route::redirect('/public', '/ar', 301);

Route::get('/{locale}/home', function (Request $request, string $locale) {
    $query = $request->getQueryString();

    return redirect('/'.$locale.($query ? '?'.$query : ''), 301);
})->whereIn('locale', ['ar', 'en']);


// Localized public routes: language prefixes and middleware are defined here.
Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath']
    ],
    function () {

        Route::get('', [PageController::class, 'home'])->name('home')->middleware(\App\Http\Middleware\AgentContent::class);
        Route::get('/b2b', [PageController::class, 'b2b'])->name('b2b');
        Route::get('/blogs', [PageController::class, 'blog'])->name('blog');
        Route::get('/blogs/{slug}', [PageController::class, 'blogPost'])->name('blogs-single');
        Route::get('/services', [PageController::class, 'services'])->name('services');
        Route::redirect('/services/mens-laundry', '/ar/services/wash-and-iron', 301);
        Route::redirect('/services/carpets-furnishings', '/ar/services/carpet-upholstery-cleaning', 301);
        Route::redirect('/services/medical-military', '/ar/b2b', 301);
        Route::redirect('/about-us', '/en/why-us', 301);
        Route::get('/services/{slug}', [PageController::class, 'servicePost'])->name('services.single');
        Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing')->middleware(\App\Http\Middleware\AgentContent::class);
        Route::get('/riyadh', [PageController::class, 'coverage'])->name('coverage');
        Route::get('/riyadh/{slug}', [PageController::class, 'district'])->name('coverage.district');
        Route::get('/contact-us', [PageController::class, 'contactUs'])->name('contact');
        Route::post('/contact-us', [PageController::class, 'contactUsRequest'])->name('contact.submit');
        Route::get('/faq', [PageController::class, 'faq'])->name('faq');
        Route::get('/why-us', [PageController::class, 'whyUs'])->name('why-us');
        Route::get('/app-features', [PageController::class, 'appFeatures'])->name('app.features');
        Route::get('/testimonials', [PageController::class, 'testimonials'])->name('testimonials');


        Route::get('/terms', [PageController::class, 'terms'])->name('terms');
        Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
        Route::post('/newsletter', function () {
            $data = request()->validate([
                'email' => 'required|email|max:255',
            ]);
            DB::table('news_letters')
                ->updateOrInsert(
                    ['email' => $data['email']],
                    ['updated_at' => now(), 'created_at' => now()]
                );
            return redirect()->back()->with('success', trans('Thank you for subscribing to our newsletter'));
        })->name('newsletter');
        Route::get('/newsletter', fn () => redirect()->route('home'));

        Route::get('/gifts', [PageController::class, 'gifts'])->name('gifts');
    }
);

// A bilingual sitemap does not depend on the browser's language or session.
Route::get('/{locale}/sitemap.xml', fn () => redirect('/sitemap.xml', 301))
    ->whereIn('locale', ['ar', 'en'])->name('sitemap.localized');
Route::get('/sitemap.xml', [PageController::class, 'siteMap'])->name('sitemap');
Route::get('/sitemap-pages.xml', [PageController::class, 'siteMapPages'])->name('sitemap.pages');
Route::get('/sitemap-blog.xml', [PageController::class, 'siteMapBlog'])->name('sitemap.blog');
Route::get('/sitemap-districts.xml', [PageController::class, 'siteMapDistricts'])->name('sitemap.districts');

// ============================================================
// API documentation
// ============================================================
Route::get('/api-docs', function () {
    $username = env('API_DOCS_USERNAME', 'admin');
    $password = env('API_DOCS_PASSWORD', 'cleanstation');

    if (!isset($_SERVER['PHP_AUTH_USER']) || $_SERVER['PHP_AUTH_USER'] !== $username || $_SERVER['PHP_AUTH_PW'] !== $password) {
        header('WWW-Authenticate: Basic realm="CleanStation API Docs"');
        header('HTTP/1.0 401 Unauthorized');
        echo 'You are not authorized to view the API documentation.';
        exit;
    }
    return view('api-docs');
})->name('api-docs');

Route::get('/docs.openapi', function () {
    $username = env('API_DOCS_USERNAME', 'admin');
    $password = env('API_DOCS_PASSWORD', 'cleanstation');

    if (!isset($_SERVER['PHP_AUTH_USER']) || $_SERVER['PHP_AUTH_USER'] !== $username || $_SERVER['PHP_AUTH_PW'] !== $password) {
        header('WWW-Authenticate: Basic realm="CleanStation API Docs"');
        header('HTTP/1.0 401 Unauthorized');
        echo 'You are not authorized to view the API documentation.';
        exit;
    }

    $path = storage_path('app/private/scribe/openapi.yaml');
    if (!file_exists($path)) {
        abort(404, 'OpenAPI spec not found.');
    }

    $content = file_get_contents($path);
    $appUrl = config('app.url');
    // Replace the hardcoded server URL dynamically
    $content = preg_replace('/(servers:\s*-\s*url:\s*)[\'"].*?[\'"]/', '$1\'' . $appUrl . '\'', $content);
    // Fallback replace any other instances
    $content = str_replace('http://localhost:8000', $appUrl, $content);

    return response($content, 200, [
        'Content-Type' => 'text/yaml'
    ]);
})->name('docs.openapi');
