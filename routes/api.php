<?php

use App\Http\Controllers\Api\V1\AttendanceRecordController;
use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/v1/attendance-records', [AttendanceRecordController::class, 'index']);
Route::get('/v1/attendance-records/{attendanceRecord}', [AttendanceRecordController::class, 'show']);

// ログイン認証（トークン生成）
Route::post('/v1/login', [AuthController::class, 'login']);

// sanctum認証ルート
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/v1/attendance-records', [AttendanceRecordController::class, 'store']);
    Route::put('/v1/attendance-records/{attendanceRecord}', [AttendanceRecordController::class, 'update']);
    Route::delete('/v1/attendance-records/{attendanceRecord}', [AttendanceRecordController::class, 'destroy']);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
