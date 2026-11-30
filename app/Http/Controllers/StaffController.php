<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffController extends Controller
{
    public function index(): View
    {
        $users = User::where('admin_status', false)->get();

        return view('admin.staff-list', compact(['users']));
    }

    /**
     * 管理者向けに指定ユーザーの月次勤怠一覧を表示する
     *
     * @param  Request  $request
     * @param  string  $id  対象ユーザーID
     * @return View
     */
    public function monthlyAttendance(Request $request, string $id): View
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

    /**
     * 指定ユーザー・対象年月の勤怠データをUTF-8 BOM付きCSVでダウンロード出力する
     *
     * @param  Request  $request
     * @return StreamedResponse
     */
    public function export(Request $request): StreamedResponse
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
        $rows = $attendanceRecords->map(function ($attendance) {
            return [
                $attendance->date->format('m/d').'('.$attendance->date->isoFormat('ddd').')',
                substr($attendance->clock_in, 0, 5),
                substr($attendance->clock_out, 0, 5),
                substr($attendance->total_break_time, 0, 5),
                substr($attendance->total_time, 0, 5),
            ];
        });
        $temps = collect([$csvHeader])->concat($rows)->all();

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
