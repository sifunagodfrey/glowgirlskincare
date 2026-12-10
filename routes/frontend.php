<?php

use App\Http\Controllers\Frontend\AboutController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\ReferralController;
use App\Http\Controllers\Frontend\CategoryController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\BlogController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Http\Controllers\Payment\MpesaController;
use App\Http\Controllers\Payment\PaystackController;
use App\Http\Controllers\Payment\PesapalController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\OrderTrackingController;
use App\Http\Controllers\Frontend\FaqController;
use App\Http\Controllers\Frontend\BrandController;
use App\Http\Controllers\Frontend\NewsletterController;
use App\Http\Controllers\Frontend\NewsletterUnsubscribeController;
use App\Http\Controllers\Frontend\StaffAccountSetupController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// -------------------
// FRONTEND PAGES (PUBLIC)
// -------------------

// Home
Route::get('/', [HomeController::class, 'index'])
    ->name('frontend.home');

// Public XML sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('frontend.sitemap');
Route::get('/sitemap-{section}-{page}.xml', [SitemapController::class, 'section'])
    ->whereIn('section', ['products', 'categories', 'brands', 'blog', 'pages'])
    ->whereNumber('page')
    ->name('frontend.sitemap.section');

// About
Route::get('/about', [AboutController::class, 'index'])
    ->name('frontend.about');

// Blog
Route::get('/blog', function (Request $request) {
    abort_unless(Schema::hasTable('su_blog_posts') && Schema::hasTable('su_blog_categories'), 404);

    return app(BlogController::class)->index($request);
})->name('frontend.blog');

Route::get('/blog/{slug}', function (string $slug) {
    abort_unless(
        Schema::hasTable('su_blog_posts') && Schema::hasTable('su_blog_categories')
        && Schema::hasTable('su_blog_tags') && Schema::hasTable('su_post_tag'),
        404
    );

    return app(BlogController::class)->show($slug);
})->name('frontend.blog.show');

// Categories
Route::get('/categories', [CategoryController::class, 'index'])->name('frontend.categories');

Route::get('/categories/{slug}', [CategoryController::class, 'show'])
    ->name('frontend.categories.show');

// Search
Route::get('/search', [SearchController::class, 'index'])->name('frontend.search');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->name('frontend.search.suggestions');

// Promotional landing page with a redirect for existing links.
Route::get('/promotional-offers', [ProductController::class, 'limitedOffers'])
    ->name('frontend.limited-offers');
Route::get('/limited-offers-today', fn () => redirect()->route('frontend.limited-offers', request()->query(), 301));

// Products
Route::get('/products', [ProductController::class, 'index'])
    ->name('frontend.products');

// Single product page lives at /product/{slug} (singular).
Route::get('/product/{slug}', [ProductController::class, 'show'])
    ->name('frontend.products.show');

// Old /products/{slug} links (Google, bookmarks, shares) -> permanent 301 to the new URL.
Route::redirect('/products/{slug}', '/product/{slug}', 301);

// -------------------
// REFERRAL LINKS
// -------------------
Route::get('/ref/{code}', [ReferralController::class, 'visit'])
    ->name('frontend.referral.visit')
    ->where('code', '[A-Za-z0-9]+');

// -------------------
// CART
// -------------------
Route::get('/cart', [CartController::class, 'index'])->name('frontend.cart');
Route::get('/cart/count', [CartController::class, 'count'])->name('frontend.cart.count');
Route::post('/cart/add', [CartController::class, 'add'])->name('frontend.cart.add');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('frontend.cart.remove');
Route::post('/cart/update', [CartController::class, 'update'])->name('frontend.cart.update');
Route::post('/cart/abandon', [CartController::class, 'abandon'])->name('frontend.cart.abandon')->middleware('auth');

// -------------------
// MPESA CALLBACK (public - called by Safaricom, no auth, CSRF exempt)
// -------------------
Route::post('/payments/mpesa/mpesa_stk_callback_handler', [MpesaController::class, 'handleCallback'])
    ->name('mpesa.callback')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::get('/payments/paystack/callback', [PaystackController::class, 'handleCallback'])
    ->name('frontend.checkout.paystack.callback');

Route::post('/payments/paystack/webhook', [PaystackController::class, 'handleWebhook'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('frontend.checkout.paystack.webhook');

Route::get('/payments/pesapal/callback', [PesapalController::class, 'handleCallback'])
    ->name('frontend.checkout.pesapal.callback');

Route::match(['get', 'post'], '/payments/pesapal/ipn', [PesapalController::class, 'handleIpn'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('frontend.checkout.pesapal.ipn');

// -------------------
// CHECKOUT (auth required)
// -------------------
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('frontend.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('frontend.checkout.store');
    Route::get('/checkout/locations', [CheckoutController::class, 'locations'])->name('frontend.checkout.locations');
    Route::get('/checkout/payment', [CheckoutController::class, 'payment'])->name('frontend.checkout.payment');
    Route::post('/checkout/payment', [CheckoutController::class, 'processPayment'])->name('frontend.checkout.payment.store');

    // ---------------
    // Mpesa polling - after STK push is sent
    // ---------------
    Route::get('/checkout/mpesa/polling',  [MpesaController::class, 'pollingScreen'])->name('frontend.checkout.mpesa.polling');
    Route::get('/checkout/mpesa/status',   [MpesaController::class, 'pollStatus'])->name('frontend.checkout.mpesa.status');
    Route::post('/checkout/mpesa/timeout', [MpesaController::class, 'reportTimeout'])->name('frontend.checkout.mpesa.timeout');
});

// -------------------
// GENERAL
// -------------------
Route::get('/testimonials', function () {
    return view('frontend.testimonials.index');
})->name('frontend.testimonials');

Route::get('/faq', [FaqController::class, 'index'])->name('frontend.faq');

Route::get('/contact', [App\Http\Controllers\Frontend\ContactController::class, 'index'])->name('frontend.contact');

// ---------------
// Public order tracking (no login required)
// ---------------
Route::get('/track-order', [OrderTrackingController::class, 'show'])->name('frontend.track-order');
Route::post('/track-order', [OrderTrackingController::class, 'track'])->name('frontend.track-order.track');
Route::get('/contact-us', [App\Http\Controllers\Frontend\ContactController::class, 'index'])
    ->name('frontend.contact.us');
Route::post('/contact', [App\Http\Controllers\Frontend\ContactController::class, 'store'])->name('frontend.contact.store');

Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:6,1')
    ->name('frontend.newsletter.subscribe');

Route::match(['get', 'post'], '/newsletter/unsubscribe/{subscriber}', NewsletterUnsubscribeController::class)
    ->whereNumber('subscriber')->middleware(['signed', 'throttle:20,1'])
    ->name('frontend.newsletter.unsubscribe');

Route::match(['get', 'post'], '/staff/setup/{user}', StaffAccountSetupController::class)
    ->whereNumber('user')->middleware(['signed', 'throttle:10,1'])
    ->name('frontend.staff.setup');

Route::get('/downloads', function () {
    return view('frontend.downloads.index');
})->name('frontend.downloads');
// -------------------
// ACCOUNT DELETION
// -------------------
Route::get('/account-deletion', fn () => app(PageController::class)->showOrFallback('account-deletion', 'frontend.account-deletion.index'))
    ->name('frontend.account-deletion');
// -------------------
// LEGAL
// -------------------
Route::get('/cookie-policy', [PageController::class, 'show'])->defaults('slug', 'cookie-policy')
    ->name('frontend.cookie-policy');

Route::get('/terms-conditions', fn () => app(PageController::class)->showOrFallback('terms-and-conditions', 'frontend.pages.policy-unavailable'))
    ->name('frontend.terms');

Route::get('/refund-policy', [PageController::class, 'show'])->defaults('slug', 'refund-policy')
    ->name('frontend.refund-policy');

Route::get('/privacy-policy', fn () => app(PageController::class)->showOrFallback('privacy-policy', 'frontend.pages.policy-unavailable'))
    ->name('frontend.privacy-policy.public');

Route::get('/business-locations', fn () => redirect()->to(route('frontend.contact') . '#business-locations', 301))
    ->name('frontend.business-locations');

Route::get('/pages/{slug}', [PageController::class, 'show'])->name('frontend.pages.show');
// -------------------
// ACCOUNT
// -------------------
Route::get('/account', fn() => view('frontend.account.index'))
    ->name('frontend.account');

Route::get('/favorites', fn() => view('frontend.favorites.index'))
    ->name('frontend.favorites');

// -------------------
// TOP BRANDS
// -------------------
Route::get('/brands', [BrandController::class, 'index'])->name('frontend.brands');
Route::get('/brands/{slug}', [BrandController::class, 'show'])->name('frontend.brands.show');

