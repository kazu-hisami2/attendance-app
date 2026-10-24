<?php

use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\StampCorrectRequestController;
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
    Route::get('/attendance', [AttendanceRecordController::class, 'clockView'])->name('attendance.clockView');
    Route::post('/attendance', [AttendanceRecordController::class, 'clock'])->name('attendance.clock');
    Route::get('/attendance/list', [AttendanceRecordController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/{id}', [AttendanceRecordController::class, 'show'])->name('attendance.show');
    Route::post('/attendance/{id}', [StampCorrectRequestController::class, 'store'])->name('correction.store');
    Route::get('/stamp_correction_request/list', [StampCorrectRequestController::class, 'index'])->name('staff-correction.index');
    Route::get('/application/{id}', [StampCorrectRequestController::class, 'show'])->name('staff-correction.show');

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
