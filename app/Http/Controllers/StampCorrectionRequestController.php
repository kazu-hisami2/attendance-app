<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\ProposalBreak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StampCorrectionRequestController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // 管理者ならばすべての申請を取得
        if ($user->admin_status) {
            $applications = Application::with(['user', 'attendanceRecord'])->get();

            return view('admin.admin-application-list', compact('applications'));
        }

        $formattedApplications = Application::getFormattedApplications($user->id);

        return view('user.user-application-list', compact('user', 'formattedApplications'));
    }

    public function store(AttendanceRequest $request, string $id)
    {
        $attendanceRecord = AttendanceRecord::where('user_id', Auth::id())
            ->findOrFail($id);

        $correctRequest = Application::create([
            'attendance_record_id' => $attendanceRecord->id,
            'user_id' => Auth::id(),
            'new_date' => $attendanceRecord->date,
            'new_clock_in' => $request->input('new_clock_in'),
            'new_clock_out' => $request->input('new_clock_out'),
            'comment' => $request->input('comment'),
            'status' => 1,
        ]);

        $breakIns = $request->input('new_break_in', []);
        $breakOuts = $request->input('new_break_out', []);

        foreach ($breakIns as $index => $breakIn) {
            $breakOut = $breakOuts[$index] ?? null;

            // 両方空なら保存をスキップ
            if (empty($breakIn) && empty($breakOut)) {
                continue;
            }

            ProposalBreak::create([
                'application_id' => $correctRequest->id,
                'break_in' => $breakIn,
                'break_out' => $breakOut,
            ]);
        }

        // 詳細画面へリダイレクト
        return redirect()->route('attendance.show', $id);
    }

    public function show(string $id)
    {
        // ログインユーザー自身の申請であることを保証しつつ、関連データと一緒に取得
        $application = Application::with(['proposalBreaks', 'attendanceRecord'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $data = $application->getDetailData();
        $user = Auth::user();

        return view('user.user-detail', compact('data', 'user'));
    }

    public function adminShow(string $id)
    {
        $application = Application::where('id', $id)->findOrFail($id);
        $user = $application->user;

        return view('admin.admin-application-detail', compact(['application', 'user']));
    }

    public function approve(Request $request, string $id)
    {
        $application = Application::findOrFail($id);
        $attendance = $application->attendanceRecord;

        // 申請のステータスを承認済みに変更
        $application->update(['status' => 2]);

        $attendance->updateWithBreaks([
            'date' => $application->new_date,
            'clock_in' => $application->new_clock_in,
            'clock_out' => $application->new_clock_out,
            'comment' => $application->comment,
        ], $request->all());

        $attendance->load('attendanceBreaks');

        $attendance->update([
            'total_break_time' => $attendance->calculateTotalBreakTime(),
            'total_time' => $attendance->calculateTotalTime(),
        ]);

        return redirect()->route('applications.index');
    }
}
