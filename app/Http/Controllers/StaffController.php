<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index()
    {
        $users = User::where('admin_status', false)->get();

        return view('admin.staff-list', compact(['users']));
    }

    public function monthlyAttendance(Request $request, string $id)
    {
        $date = $request->has('date') ? Carbon::parse($request->query('date')) : Carbon::now();
        $startDate = $date->copy()->startOfMonth();

        $previousMonth = $startDate->copy()->subMonth()->format('Y-m');
        $nextMonth = $startDate->copy()->addMonth()->format('Y-m');

        $user = User::find($id);
        $formattedAttendanceRecords = AttendanceRecord::getMonthlyAttendanceRecords($id, $startDate);

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    public function export(Request $request)
    {
        $userId = $request->user_id;
        $yearMonth = $request->year_month;

        $attendanceRecords = AttendanceRecord::where('user_id', $userId)
            ->where('date', 'LIKE', $yearMonth.'%')
            ->orderBy('date', 'asc')
            ->get();

        $user = User::find($userId);

        $csvHeader = [
            '日付', '出勤時刻', '退勤時刻', '休憩時間', '実働時間',
        ];
        $temps = [];
        array_push($temps, $csvHeader);

        foreach ($attendanceRecords as $attendance) {
            $temp = [
                $attendance->date->format('m/d').'('.$attendance->date->isoFormat('ddd').')',
                substr($attendance->clock_in, 0, 5),
                substr($attendance->clock_out, 0, 5),
                substr($attendance->total_break_time, 0, 5),
                substr($attendance->total_time, 0, 5),
            ];
            array_push($temps, $temp);
        }

        $filename = $user->name.'さんの'.Carbon::parse($yearMonth)->format('Y年m月').'の勤怠.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($temps) {
            $stream = fopen('php://output', 'w');

            fwrite($stream, "\xEF\xBB\xBF");

            foreach ($temps as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        };

        return response()->stream($callback, 200, $headers);
    }
}
