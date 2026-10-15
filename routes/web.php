<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

// 管理者ログインのルーティング
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest');
Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(config('fortify.middleware', 'web'));

// スタッフページ用ルート
Route::middleware('auth')->group(function () {
    Route::get('/attendance', fn () => '勤怠登録（準備中）');

    // ログアウト後のページ遷移
    Route::get('/', function () {
        return redirect()->route('login');
    });
});

// 管理者ページ用のルート
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/attendance/list', fn () => '勤怠一覧（準備中）');

    // 管理者ページのログアウト処理
    Route::post('/admin/logout', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    });

});
