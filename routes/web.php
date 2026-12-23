<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BuilderController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\LeadFormController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AgentDirectoryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\Auth\GoogleController;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\User\Dashboard;
use App\Livewire\Subscription\Checkout;
use App\Livewire\PropertyCompare;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{slug}/brochure', [PropertyController::class, 'brochure'])->name('properties.brochure');
Route::get('/properties/{slug}', [PropertyController::class, 'show'])->name('properties.show');
Route::get('/search', [PropertyController::class, 'search'])->name('properties.search');
Route::post('/inquiry', [PropertyController::class, 'inquiry'])->middleware('throttle:10,1')->name('properties.inquiry');

// Lead forms (same addresses as the old WordPress site)
Route::get('/post-your-property', [LeadFormController::class, 'createProperty'])->name('leads.property');
Route::post('/post-your-property', [LeadFormController::class, 'storeProperty'])->middleware('throttle:6,1')->name('leads.property.store');
Route::get('/post-your-property/thank-you', [LeadFormController::class, 'thanks'])->defaults('kind', 'property')->name('leads.property.thanks');
Route::get('/post-your-requirement', [LeadFormController::class, 'createRequirement'])->name('leads.requirement');
Route::post('/post-your-requirement', [LeadFormController::class, 'storeRequirement'])->middleware('throttle:6,1')->name('leads.requirement.store');
Route::get('/post-your-requirement/thank-you', [LeadFormController::class, 'thanks'])->defaults('kind', 'requirement')->name('leads.requirement.thanks');
Route::post('/otp/send', [OtpController::class, 'send'])->middleware('throttle:6,1')->name('otp.send');
Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:20,1')->name('otp.verify');
Route::post('/enquire', [LeadFormController::class, 'storeEnquiry'])->middleware('throttle:10,1')->name('leads.enquiry');

// Razorpay webhook (no login, no CSRF: checked by signature)
Route::post('/payments/razorpay/webhook', [RazorpayController::class, 'webhook'])->middleware('throttle:120,1')->name('payments.razorpay.webhook');

// Builders & projects
Route::get('/builders', [BuilderController::class, 'index'])->name('builders.index');
Route::get('/builders/register', [BuilderController::class, 'create'])->name('builders.register');
Route::post('/builders/register', [BuilderController::class, 'store'])->middleware('throttle:5,1')->name('builders.register.store');
Route::get('/builders/register/thank-you', [BuilderController::class, 'thanks'])->name('builders.register.thanks');
Route::get('/builders/{slug}', [BuilderController::class, 'show'])->name('builders.show');
Route::get('/projects', fn () => redirect()->route('builders.index', [], 301));
Route::get('/projects/{slug}', [BuilderController::class, 'project'])->name('projects.show');
Route::get('/builders-projects-in-indore-jaipur', fn () => redirect()->route('builders.index', [], 301));

Route::get('/agents', [AgentDirectoryController::class, 'index'])->name('agents.index');
Route::post('/testimonials', [AgentDirectoryController::class, 'storeTestimonial'])->middleware('throttle:5,1')->name('testimonials.store');
Route::get('/testimonials', fn () => redirect()->to(route('agents.index') . '#reviews', 301));
Route::get('/reviews', fn () => redirect()->to(route('agents.index') . '#reviews', 301));
Route::get('/emi-calculator', [PageController::class, 'emi'])->name('pages.emi');
Route::get('/agents/{id}', [AgentController::class, 'show'])->name('agents.show');

Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('contact.submit');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/blog', [PageController::class, 'blog'])->name('pages.blog');
Route::get('/blog/{slug}', [PageController::class, 'blogShow'])->name('pages.blog.show');

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');

    // Google Socialite Routes
    Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);
});

// Email Verification Routes
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', \App\Livewire\Auth\VerifyEmail::class)
        ->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect('/dashboard')->with('success', 'Email verified successfully!');
    })->middleware(['signed'])->name('verification.verify');

    Route::post('/email/verification-notification', function (\Illuminate\Http\Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('message', 'Verification link sent!');
    })->middleware(['throttle:6,1'])->name('verification.send');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Dispatcher redirecting according to role
    Route::get('/dashboard', function () {
        $user = auth()->user();
        if ($user->hasAnyRole(['Super Admin', 'Admin', 'Content Manager']) || $user->role === 'admin') {
            return redirect('/admin');
        }
        if ($user->hasRole('Agent') || $user->role === 'agent') {
            return redirect()->route('agent.dashboard');
        }
        return redirect()->route('customer.dashboard');
    })->name('dashboard');

    Route::get('/checkout', Checkout::class)->name('subscription.checkout');
    Route::post('/payments/razorpay/verify', [RazorpayController::class, 'verify'])->middleware('throttle:20,1')->name('payments.razorpay.verify');
    Route::post('/payments/razorpay/failed', [RazorpayController::class, 'failed'])->middleware('throttle:20,1')->name('payments.razorpay.failed');
    
    Route::get('/logout', function () {
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();
        return redirect()->route('home')->with('success', 'Logged out successfully.');
    })->name('logout');
});

// Customer Dashboard Routes
Route::middleware(['auth', 'verified', 'customer'])->prefix('account')->group(function () {
    Route::get('/dashboard', \App\Livewire\Customer\CustomerDashboard::class)->name('customer.dashboard');
});

// Agent Dashboard Routes
Route::middleware(['auth', 'verified', 'agent'])->prefix('agent')->group(function () {
    Route::get('/dashboard', \App\Livewire\Agent\AgentDashboard::class)->name('agent.dashboard');
});

// Compare Properties
Route::get('/compare', PropertyCompare::class)->name('compare');

Route::get('/compare/add/{id}', function (int $id) {
    if (!\App\Models\Property::where('id', $id)->where('published', true)->exists()) {
        return redirect()->back()->with('error', 'That property is no longer available.');
    }
    $compareList = array_map('intval', session()->get('compare_list', []));
    if (!in_array($id, $compareList, true)) {
        if (count($compareList) >= 3) {
            return redirect()->route('compare')->with('error', 'You can compare up to 3 properties. Remove one to add another.');
        }
        $compareList[] = $id;
        session()->put('compare_list', $compareList);
    }
    return redirect()->route('compare')->with('success', 'Added to compare.');
})->name('compare.add');

Route::get('/wishlist/toggle/{id}', function (int $id) {
    if (!auth()->check()) {
        return redirect()->route('login')->with('error', 'Log in to save properties to your wishlist.');
    }
    if (!\App\Models\Property::where('id', $id)->exists()) {
        return redirect()->back()->with('error', 'That property is no longer available.');
    }
    $result = auth()->user()->favoriteProperties()->toggle($id);
    $added = !empty($result['attached']);
    return redirect()->back()->with('success', $added ? 'Saved to your wishlist.' : 'Removed from your wishlist.');
})->name('wishlist.toggle');

/*
|--------------------------------------------------------------------------
| SEO: sitemaps, landing pages, old-URL redirects (keep these last)
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages']);
Route::get('/sitemap-locations.xml', [SitemapController::class, 'locations']);
Route::get('/sitemap-properties-{page}.xml', [SitemapController::class, 'properties'])->whereNumber('page');
Route::get('/sitemap-blog.xml', [SitemapController::class, 'blog']);
Route::get('/sitemap-agents.xml', [SitemapController::class, 'agents']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);

// /property-in-indore, /commercial-property-for-rent-in-indore, /residential-property ...
Route::get('/{seoSlug}', [PropertyController::class, 'landing'])
    ->where('seoSlug', '([a-z0-9-]+-)?property(-[a-z0-9-]+)?')
    ->name('properties.landing');

// Old WordPress URLs and admin-defined redirects; 404 otherwise
Route::fallback(LegacyRedirectController::class);
