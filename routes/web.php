<?php

use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\PaymentWebhookController;
use App\Http\Controllers\Public\TelegramWebhookController;
use App\Models\Business;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public SaaS Homepage
Route::get('/', function () {
    try {
        $plansEnabled = (bool) config('subscription.plans_enabled', false);
        $plans = $plansEnabled ? Plan::where('is_active', true)->orderBy('sort_order')->get() : collect();
    } catch (\Throwable $e) {
        $plans = collect();
    }

    try {
        $demoBusiness = Business::where('slug', 'romdoul-kitchen')->first();
    } catch (\Throwable $e) {
        $demoBusiness = null;
    }

    // Real Live System Metrics from Database
    try {
        $activeOutlets = Business::where('status', 'active')->count();
        $totalBranches = \App\Models\BusinessBranch::where('is_active', true)->count();
        $outletsCount = max($activeOutlets, $totalBranches);

        $totalQrScans = (int) \App\Models\QrCode::withoutGlobalScopes()->sum('scan_count');
        $totalScanEvents = (int) \App\Models\QrScanEvent::count();
        $totalMenuViews = max($totalQrScans, $totalScanEvents);

        $totalProducts = (int) \App\Models\Product::withoutGlobalScopes()->count();
        $totalOrders = (int) \App\Models\Order::withoutGlobalScopes()->count();
    } catch (\Throwable $e) {
        $outletsCount = 0;
        $totalMenuViews = 0;
        $totalProducts = 0;
        $totalOrders = 0;
    }

    $liveStats = [
        'active_outlets' => $outletsCount,
        'menu_views' => $totalMenuViews,
        'total_products' => $totalProducts,
        'total_orders' => $totalOrders,
    ];

    return view('welcome', compact('plans', 'demoBusiness', 'liveStats'));
})->name('home');

// Quick Locale Switcher
Route::get('/locale/{lang}', function (string $lang, Request $request) {
    if (in_array($lang, ['en', 'km'], true)) {
        session(['locale' => $lang]);
        App::setLocale($lang);

        if ($user = $request->user()) {
            $user->update(['preferred_locale' => $lang]);
        }
    }

    return back();
})->name('locale.switch');

// Unified Dashboard redirect
Route::get('/dashboard', function () {
    $user = Auth::user();
    if ($user && $user->is_super_admin) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('business.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:auth-sensitive')
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->middleware('throttle:auth-sensitive')
        ->name('profile.destroy');

    // User-scoped Security & MFA Center (accessible to Super Admins without a business workspace)
    Route::prefix('account/security')->name('account.security.')->group(function (): void {
        Route::get('/', [AccountSecurityController::class, 'index'])->name('index');
        Route::post('/2fa/setup', [AccountSecurityController::class, 'setupTwoFactor'])
            ->middleware('throttle:auth-sensitive')
            ->name('2fa.setup');
        Route::post('/2fa/confirm', [AccountSecurityController::class, 'confirmTwoFactor'])
            ->middleware('throttle:auth-sensitive')
            ->name('2fa.confirm');
        Route::post('/2fa/cancel', [AccountSecurityController::class, 'cancelTwoFactor'])
            ->middleware('throttle:auth-sensitive')
            ->name('2fa.cancel');
        Route::post('/2fa/recovery-codes', [AccountSecurityController::class, 'regenerateRecoveryCodes'])
            ->middleware('throttle:auth-sensitive')
            ->name('2fa.recovery-codes');
        Route::delete('/2fa', [AccountSecurityController::class, 'disableTwoFactor'])
            ->middleware('throttle:auth-sensitive')
            ->name('2fa.disable');
        Route::post('/sessions/revoke-others', [AccountSecurityController::class, 'revokeOtherSessions'])
            ->middleware('throttle:auth-sensitive')
            ->name('sessions.revoke-others');
    });
});

// Backward compatibility redirect for /business/* -> /app/*
Route::get('/business/{path}', function (Request $request, string $path) {
    $query = $request->getQueryString();
    return redirect('/app/' . $path . ($query ? '?' . $query : ''));
})->where('path', '.*');

// Telegram Official Bot Webhook
Route::post('/webhooks/telegram', [TelegramWebhookController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('webhooks.telegram');

// ABA PayWay Official Webhook Callback
Route::post('/webhooks/aba-payway/{reference}', [PaymentWebhookController::class, 'abaPayWay'])
    ->middleware('throttle:120,1')
    ->name('webhooks.aba-payway');

require __DIR__.'/auth.php';
