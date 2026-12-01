<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\StreamerController;
use App\Http\Controllers\TitleController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Everyone signed in (creators see only their own titles; the API scopes the data).
Route::middleware('portal')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/titles', [TitleController::class, 'index'])->name('titles.index');
    Route::get('/titles/{title}', [TitleController::class, 'show'])->whereNumber('title')->name('titles.show');
    Route::get('/revenue/{month?}', [RevenueController::class, 'show'])->where('month', '\d{4}-\d{2}')->name('revenue.show');
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
});

// Team (admin, staff, finance): who watched each video. View only.
Route::get('/titles/{title}/videos/{video}/viewers', [TitleController::class, 'viewers'])
    ->whereNumber(['title', 'video'])->middleware('portal:view_people')->name('titles.viewers');

// Team (admin, staff, finance): streamers, their subscriptions, billing and payments. View only;
// checking a payment with M-Pesa (below) is admin and finance only.
Route::middleware('portal:view_billing')->group(function () {
    Route::get('/streamers', [StreamerController::class, 'index'])->name('streamers.index');
    Route::get('/streamers/{streamer}', [StreamerController::class, 'show'])->whereUuid('streamer')->name('streamers.show');
    Route::get('/payments', [StreamerController::class, 'payments'])->name('payments.index');
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
});

// Admin and finance: ask M-Pesa about pending payments (a transaction query).
Route::middleware('portal:check_payments')->group(function () {
    Route::post('/payments/check-pending', [StreamerController::class, 'checkPending'])->name('payments.check-pending');
    Route::post('/payments/{payment}/check', [StreamerController::class, 'check'])->whereUuid('payment')->name('payments.check');
});

// Admin and staff: content.
Route::middleware('portal:manage_content')->group(function () {
    Route::get('/titles/new', [TitleController::class, 'create'])->name('titles.create');
    Route::post('/titles', [TitleController::class, 'store'])->name('titles.store');
    Route::patch('/titles/{title}', [TitleController::class, 'update'])->whereNumber('title')->name('titles.update');
    Route::post('/titles/{title}/images/{kind}', [TitleController::class, 'uploadImage'])
        ->whereNumber('title')->whereIn('kind', ['poster', 'backdrop', 'thumbnail', 'mobile_backdrop'])->name('titles.image');
    Route::post('/titles/{title}/videos', [TitleController::class, 'addVideo'])->whereNumber('title')->name('titles.videos.store');
});

// Admin only: subscription plans, the payout pool and portal users.
Route::middleware('portal:manage_plans')->group(function () {
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::patch('/plans/{code}', [PlanController::class, 'update'])->where('code', '[a-z0-9]+(-[a-z0-9]+)*')->name('plans.update');
});
Route::put('/revenue/{month}/pool', [RevenueController::class, 'setPool'])
    ->where('month', '\d{4}-\d{2}')->middleware('portal:set_pool')->name('revenue.pool');
Route::middleware('portal:manage_users')->group(function () {
    Route::get('/people/roles', [PeopleController::class, 'roles'])->name('people.roles');
    Route::get('/people/{group}', [PeopleController::class, 'index'])->whereIn('group', ['team', 'creators'])->name('people.index');
    Route::post('/people', [PeopleController::class, 'store'])->name('people.store');
    Route::patch('/people/{user}', [PeopleController::class, 'update'])->whereUuid('user')->name('people.update');
});
