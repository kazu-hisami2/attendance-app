<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceCorrectRequest;
use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use App\Models\ProposalBreak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StampCorrectRequestController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $formattedApplications = AttendanceCorrectRequest::getFormattedApplications($user->id);

        return view('user.user-application-list', compact('user', 'formattedApplications'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    public function store(StoreAttendanceCorrectRequest $request, $id)
    {
        $attendanceRecord = AttendanceRecord::where('user_id', Auth::id())
            ->findOrFail($id);

        $correctRequest = AttendanceCorrectRequest::create([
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
                'attendance_correct_request_id' => $correctRequest->id,
                'break_in' => $breakIn,
                'break_out' => $breakOut,
            ]);
        }

        // 詳細画面へリダイレクト
        return redirect()->route('attendance.show', $id);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // ログインユーザー自身の申請であることを保証しつつ、関連データと一緒に取得
        $application = AttendanceCorrectRequest::with(['proposalBreaks', 'attendanceRecord'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $data = $application->getDetailData();
        $user = Auth::user();

        return view('user.user-detail', compact('data', 'user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
