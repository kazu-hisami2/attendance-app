<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationRequest;
use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\ProposalBreak;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApplicationController extends Controller
{
    /**
     * 修正申請一覧を表示する（管理者は全件、一般ユーザーは自身の申請一覧）
     *
     * @return View
     */
    public function index(): View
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

    /**
     * 勤怠修正申請と提案休憩データを新規作成する
     *
     * @param  StoreApplicationRequest  $request
     * @param  string  $id  対象の勤怠レコードID
     * @return RedirectResponse
     */
    public function store(StoreApplicationRequest $request, string $id): RedirectResponse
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


    public function show(string $id): View
    {
        // ログインユーザー自身の申請であることを保証しつつ、関連データと一緒に取得
        $application = Application::with(['proposalBreaks', 'attendanceRecord'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $data = $application->getDetailData();
        $user = Auth::user();

        return view('user.user-detail', compact('data', 'user'));
    }

    /**
     * 管理者向けに勤怠修正申請の詳細画面を表示する
     *
     * @param  string  $id  申請ID
     * @return View
     */
    public function adminShow(string $id): View
    {
        $application = Application::where('id', $id)->findOrFail($id);
        $user = $application->user;

        return view('admin.admin-application-detail', compact(['application', 'user']));
    }

    /**
     * 勤怠修正申請を承認し、勤怠記録と休憩データを更新・再計算する
     *
     * 申請ステータスを承認済み（2）へ更新したうえで、紐づく勤怠レコードに内容を反映し、
     * 休憩合計時間と実働時間を再計算して保存する。
     *
     * @param  Request  $request
     * @param  string  $id  申請ID
     * @return RedirectResponse
     */
    public function approve(Request $request, string $id): RedirectResponse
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

        return redirect()->route('application.index');
    }
}
