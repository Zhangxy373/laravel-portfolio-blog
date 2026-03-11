<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /admin',
        'Disallow: /api/',
        'Disallow: /media/',
        'Disallow: /search',
    ];

    foreach (array_keys(config('app.supported_locales', [])) as $locale) {
        $lines[] = "Disallow: /{$locale}/search";
    }

    return response(implode("\n", $lines) . "\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
        'X-Robots-Tag' => 'noindex, nofollow',
    ]);
})->name('robots');

Route::redirect('/', '/' . config('app.default_locale', 'zh-hans'));

Route::prefix('{locale}')
    ->where(['locale' => 'zh-hans|zh-hant|en'])
    ->middleware(['locale', 'theme'])
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('/feed', [HomeController::class, 'feed'])->name('home.feed');
        Route::get('/about', [ProfileController::class, 'index'])->name('profile');
        Route::get('/about/resume/export', [ProfileController::class, 'exportResume'])->name('profile.resume.export');
        
        Route::prefix('blog')->name('blog.')->group(function () {
            Route::get('/', [BlogController::class, 'index'])->name('index');
            Route::get('/tag/{slug}', [BlogController::class, 'tag'])->name('tag');
            Route::get('/category/{slug}', [BlogController::class, 'category'])->name('category');
            Route::get('/series/{slug}', [BlogController::class, 'series'])->name('series');
            Route::get('/{slug}', [BlogController::class, 'show'])->name('show');
        });
        
        Route::prefix('portfolio')->name('portfolio.')->group(function () {
            Route::get('/', [PortfolioController::class, 'index'])->name('index');
            Route::get('/type/{type}', [PortfolioController::class, 'type'])->name('type');
            Route::get('/{slug}', [PortfolioController::class, 'show'])->name('show');
        });
        
        Route::get('/search', [SearchController::class, 'index'])
            ->middleware('throttle:search')
            ->name('search');
        
        Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');
        
        Route::middleware('guest')->group(function () {
            Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
            Route::post('/login', [LoginController::class, 'login']);
            Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
            Route::post('/register', [RegisterController::class, 'register']);
            Route::get('/password/reset', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
            Route::post('/password/email', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
            Route::get('/password/reset/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
            Route::post('/password/reset', [PasswordResetController::class, 'reset'])->name('password.update');
        });
        
        Route::middleware('auth')->group(function () {
            Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
            Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
            Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
                ->middleware('signed')
                ->name('verification.verify');
            Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
                ->middleware('throttle:6,1')
                ->name('verification.send');
        });
        
        Route::middleware(['auth', 'verified', 'throttle.content'])->group(function () {
            Route::post('/comments', [CommentController::class, 'store'])
                ->middleware('throttle:comment')
                ->name('comments.store');
            Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
            Route::post('/likes/{content}', [LikeController::class, 'toggle'])->name('likes.toggle');
        });
    });

Route::get('/media/{uuid}/{variant}', [MediaController::class, 'serve'])
    ->middleware('signed.media')
    ->name('media.serve');

Route::get('/media/hls/{uuid}/{file}', [MediaController::class, 'serveHls'])
    ->middleware('signed.media')
    ->name('media.hls');

Route::post('/theme', [HomeController::class, 'setTheme'])->name('theme.set');
