<?php

use App\Http\Controllers\ChefAuthController;
use App\Http\Controllers\DisplayController;
use App\Http\Middleware\EnsureChefRingAccess;
use App\Livewire\ChefRoomControl;
use App\Livewire\JudgeJoin;
use App\Livewire\JudgeSparringPanel;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
