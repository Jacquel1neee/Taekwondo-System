<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChefAuthController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Middleware\EnsureChefRingAccess;
use App\Livewire\ChefRoomControl;
use App\Livewire\JudgeJoin;
use App\Livewire\JudgeSparringPanel;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/register', [PublicRegistrationController::class, 'index'])->name('registration.index');
Route::get('/register/{tournament}', [PublicRegistrationController::class, 'create'])->name('registration.create');
Route::post('/register/{tournament}', [PublicRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')->name('registration.store');

Route::get('/login', [LoginController::class, 'create'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [LoginController::class, 'store'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/chef/login', [ChefAuthController::class, 'create'])
    ->middleware('guest')
    ->name('chef.login');

Route::post('/chef/login', [ChefAuthController::class, 'store'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('chef.login.store');

Route::post('/chef/logout', [ChefAuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('chef.logout');

Route::get('/chef/ring/{ringId}', ChefRoomControl::class)
    ->whereNumber('ringId')
    ->middleware(['auth', EnsureChefRingAccess::class])
    ->name('chef.ring');

Route::get('/judge/join', JudgeJoin::class)
    ->middleware('guest')
    ->name('judge.join');

Route::get('/judge/panel/{ringId}', JudgeSparringPanel::class)
    ->whereNumber('ringId')
    ->middleware('guest')
    ->name('judge.panel');

// 公开 TV 显示页面：无需登录，所有数据来自数据库快照。
Route::get('/display/ring/{ringId}', [DisplayController::class, 'show'])
    ->whereNumber('ringId')
    ->name('display.ring');

Route::get('/display/ring/{ringId}/state', [DisplayController::class, 'state'])
    ->whereNumber('ringId')
    ->name('display.ring.state');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('tournaments', Admin\TournamentController::class)->except('show')->middleware('can:tournaments.manage');
    Route::resource('clubs', Admin\ClubController::class)->except('show')->middleware('can:clubs.manage');
    Route::resource('coaches', Admin\CoachController::class)->except('show')->middleware('can:clubs.manage');
    Route::resource('athletes', Admin\AthleteController::class)->except('show')->middleware('can:athletes.manage');
    Route::resource('rings', Admin\RingController::class)->middleware('can:rings.manage');
    Route::post('rings/{ring}/chef', [Admin\RingController::class, 'assignChef'])->middleware('can:rings.manage')->name('rings.chef');
    Route::resource('categories', Admin\CategoryController::class)->middleware('can:categories.manage');

    Route::middleware('can:categories.manage')->group(function () {
        Route::post('categories/{category}/participants', [Admin\CategoryParticipantController::class, 'store'])
            ->name('categories.participants.store');
        Route::delete('categories/{category}/participants/{entry}', [Admin\CategoryParticipantController::class, 'destroy'])
            ->name('categories.participants.destroy');
    });

    Route::middleware('can:weights.record')->prefix('weigh-in')->name('weighin.')->group(function () {
        Route::get('/', [Admin\WeighInController::class, 'index'])->name('index');
        Route::get('categories/{category}', [Admin\WeighInController::class, 'show'])->name('show');
        Route::post('entries/{entry}', [Admin\WeighInController::class, 'store'])->name('store');
        Route::get('entries/{entry}/history', [Admin\WeighInController::class, 'history'])->name('history');
    });

    Route::middleware('can:draws.manage')->prefix('draws')->name('draws.')->group(function () {
        Route::get('/', [Admin\DrawController::class, 'index'])->name('index');
        Route::get('categories/{category}', [Admin\DrawController::class, 'show'])->name('show');
        Route::post('categories/{category}', [Admin\DrawController::class, 'store'])->name('store');
    });

    Route::post('categories/{category}/pattern-schedule', [Admin\PatternScheduleController::class, 'store'])
        ->middleware('can:draws.manage')->name('pattern.schedule');

    Route::middleware('can:registrations.review')->group(function () {
        Route::get('registrations', [Admin\RegistrationQueueController::class, 'index'])->name('registrations.index');
        Route::post('entries/{entry}/approve', [Admin\EntryReviewController::class, 'approve'])->name('entries.approve');
        Route::post('entries/{entry}/reject', [Admin\EntryReviewController::class, 'reject'])->name('entries.reject');
    });
});
