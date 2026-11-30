<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceRecordRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->has('date') ? Carbon::parse($request->query('date')) : Carbon::now();
        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        $users = User::where('admin_status', false)->get();
        $attendanceRecords = AttendanceRecord::whereDate('date', $date->format('Y-m-d'))->get();

        return view('admin.admin-attendance-list', compact([
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords',
        ]));
    }

    public function edit(string $id): View
    {
        $attendance = AttendanceRecord::with(['attendanceBreaks', 'applications'])
            ->findOrFail($id);
        $attendanceRecord = $attendance->getDetailData();
        $user = $attendance->user;

        return view('admin.admin-detail', compact('attendanceRecord', 'user'));
    }

    /**
     * 管理者向けに勤怠記録と休憩データを更新し、合計時間を再計算する
     *
     * 既存休憩の更新および新規休憩の追加を行ったうえで、休憩合計時間と実働時間を再計算して保存する。
     *
     * @param  UpdateAttendanceRecordRequest  $request
     * @param  string  $id  対象の勤怠レコードID
     * @return RedirectResponse
     */
    public function update(UpdateAttendanceRecordRequest $request, string $id): RedirectResponse
    {
        $attendance = AttendanceRecord::findOrFail($id);

        $attendance->updateWithBreaks([
            'clock_in' => $request->input('new_clock_in'),
            'clock_out' => $request->input('new_clock_out'),
            'comment' => $request->input('comment'),
        ], $request->all());

        $attendance->load('attendanceBreaks');

        $attendance->update([
            'total_break_time' => $attendance->calculateTotalBreakTime(),
            'total_time' => $attendance->calculateTotalTime(),
        ]);

        return redirect()->route('attendance.show', $id);
    }
}
