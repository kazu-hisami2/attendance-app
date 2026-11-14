<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\ShowAttendanceAction;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StampCorrectionRequestController;
use App\Http\Controllers\SubmitAttendanceAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

// 管理者ログインのルーティング
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest')->name('admin.login');
Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(config('fortify.middleware', 'web'))
    ->name('admin.login');

// スタッフページ用ルート
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/attendance', [AttendanceRecordController::class, 'clockView'])->name('attendance.clockView');
    Route::post('/attendance', [AttendanceRecordController::class, 'clock'])->name('attendance.clock');
    Route::get('/attendance/list', [AttendanceRecordController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/report', [AttendanceRecordController::class, 'report'])->name('staff.report');
    Route::get('/attendance/{id}', ShowAttendanceAction::class)->name('attendance.show');
    Route::post('/attendance/{id}', SubmitAttendanceAction::class)->name('attendance.submit');
    Route::get('/stamp_correction_request/list', [StampCorrectionRequestController::class, 'index'])->name('applications.index');
    Route::get('/application/{id}', [StampCorrectionRequestController::class, 'show'])->name('staff-application.show');

    // ログアウト後のページ遷移
    Route::get('/', function () {
        return redirect()->route('login');
    });
});

// 管理者ページ用のルート
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/attendance/list', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/staff/list', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/admin/attendance/staff/{id}', [StaffController::class, 'monthlyAttendance'])->name('staff.monthly');
    Route::post('/export', [StaffController::class, 'export'])->name('staff.export');
    Route::get('/stamp_correction_request/approve/{id}', [StampCorrectionRequestController::class, 'adminShow'])->name('admin-application.show');
    Route::post('/stamp_correction_request/approve/{id}', [StampCorrectionRequestController::class, 'approve'])->name('application.approve');
    // 管理者ページのログアウト処理
    Route::post('/admin/logout', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    });

});
