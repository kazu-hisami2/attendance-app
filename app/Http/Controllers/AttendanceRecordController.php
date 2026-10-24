<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceRecordController extends Controller
{
    public function clockView()
    {
        $user = Auth::user();
        $now = Carbon::now();
        $formattedDate = $now->format('Y年m月d日').'('.$now->isoFormat('ddd').')';
        $formattedTime = $now->format('H:i:s');

        return view('user.attendance-register', compact(['user', 'formattedDate', 'formattedTime']));
    }

    public function clock(Request $request)
    {
        $user = Auth::user();
        $now = Carbon::now()->setSecond(0);
        $date = Carbon::now()->format('Y-m-d');
        $action = $request->input('action');
        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('date', $date)
            ->first();

        switch ($action) {
            case 'clock_in':
                AttendanceRecord::create([
                    'user_id' => $user->id,
                    'date' => $date,
                    'clock_in' => $now,
                ]);
                break;

            case 'break_in':
                AttendanceBreak::create([
                    'attendance_record_id' => $attendance->id,
                    'break_in' => $now,
                ]);
                break;

            case 'break_out':
                $rest = AttendanceBreak::where('attendance_record_id', $attendance->id)
                    ->whereNull('break_out')
                    ->first();

                $rest->update([
                    'break_out' => $now,
                ]);
                break;

            case 'clock_out':
                $clockOutTime = $now;
                $attendance->clock_out = $clockOutTime;
                $attendance->total_break_time = $attendance->calculateTotalBreakTime();
                $attendance->total_time = $attendance->calculateTotalTime($clockOutTime);
                $attendance->save();
                break;
        }

        return redirect()->back();
    }

    public function index(Request $request)
    {
        $date = $request->has('date') ? Carbon::parse($request->query('date')) : Carbon::now();
        $startDate = $date->copy()->startOfMonth();

        $previousMonth = $startDate->copy()->subMonth()->format('Y-m');
        $nextMonth = $startDate->copy()->addMonth()->format('Y-m');

        $formattedAttendanceRecords = AttendanceRecord::getMonthlyAttendanceRecords(Auth::id(), $startDate);

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    public function show($id)
    {
        $attendanceRecord = AttendanceRecord::with(['attendanceBreaks', 'attendanceCorrectRequests'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $data = $attendanceRecord->getDetailData();
        $user = Auth::user();

        return view('user.user-detail', compact('data', 'user'));
    }
}
