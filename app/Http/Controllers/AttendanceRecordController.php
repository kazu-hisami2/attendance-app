<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceRecordController extends Controller
{
    /**
     * 打刻画面を表示する
     *
     * @return View
     */
    public function clockView(): View
    {
        $user = Auth::user();
        $now = Carbon::now();
        $formattedDate = $now->format('Y年m月d日').'('.$now->isoFormat('ddd').')';
        $formattedTime = $now->format('H:i:s');

        return view('user.attendance-register', compact(['user', 'formattedDate', 'formattedTime']));
    }

    /**
     * 打刻アクション（出勤・休憩入・休憩戻・退勤）を処理する
     *
     * 秒数を0に丸めた現在時刻で打刻を記録し、退勤時は休憩時間と実働時間を算出して保存する。
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function clock(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $now = Carbon::now()->setSecond(0);
        $date = Carbon::now()->format('Y-m-d');
        $action = $request->input('action');
        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('date', $date)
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
                $attendance->clock_out = $now;
                $attendance->update([
                    'total_break_time' => $attendance->calculateTotalBreakTime(),
                    'total_time' => $attendance->calculateTotalTime(),
                ]);
                break;
        }

        return redirect()->back();
    }

    public function index(Request $request): View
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

    public function show(string $id): View
    {
        $attendanceRecord = AttendanceRecord::with(['attendanceBreaks', 'applications'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $data = $attendanceRecord->getDetailData();
        $user = Auth::user();

        return view('user.user-detail', compact('data', 'user'));
    }

    /**
     * 過去6ヶ月の勤怠レポート画面を表示する
     *
     * @return View
     */
    public function report(): View
    {
        $data = AttendanceRecord::getReportData(Auth::id());

        return view('reports.index', $data);
    }
}
