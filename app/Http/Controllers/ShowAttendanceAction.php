<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class ShowAttendanceAction extends Controller
{
    public function __invoke(string $id)
    {
        if (Auth::user()->admin_status) {
            return app(AdminController::class)->edit($id);
        }

        return app(AttendanceRecordController::class)->show($id);
    }
}
