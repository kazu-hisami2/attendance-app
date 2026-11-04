<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use Illuminate\Support\Facades\Auth;

class SubmitAttendanceAction extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(AttendanceRequest $request, string $id)
    {
        if (Auth::user()->admin_status) {
            return app(AdminController::class)->update($request, $id);
        }

        return app(StampCorrectionRequestController::class)->store($request, $id);
    }
}
