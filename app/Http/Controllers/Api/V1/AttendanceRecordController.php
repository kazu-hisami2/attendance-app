<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AttendanceRecordController extends Controller
{
    public function index(IndexAttendanceRecordRequest $request): AnonymousResourceCollection
    {
        $perPage = $request->input('per_page', 20);

        $attendanceRecords = AttendanceRecord::with('user')
            ->when($request->user_id, function ($query, $userId) {
                $query->where('user_id', $userId);
            })
            ->when($request->date, function ($query, $date) {
                $query->where('date', $date);
            })
            ->when($request->month, function ($query, $month) {
                $query->where('date', 'like', "{$month}%");
            })
            ->latest('date')
            ->paginate($perPage);

        return AttendanceRecordResource::collection($attendanceRecords);
    }

    public function store(StoreAttendanceRecordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $attendanceRecord = $request->user()->attendanceRecords()->create($validated);
        $attendanceRecord->load(['user', 'attendanceBreaks']);
        $breakTime = $attendanceRecord->calculateTotalBreakTime();
        $totalTime = $attendanceRecord->calculateTotalTime();
        $attendanceRecord->update([
            'total_break_time' => $breakTime,
            'total_time' => $totalTime,
        ]);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        $attendanceRecord->load(['user', 'attendanceBreaks', 'applications']);

        return new AttendanceRecordResource($attendanceRecord);
    }

    public function update(UpdateAttendanceRecordRequest $request, AttendanceRecord $attendanceRecord): JsonResponse
    {
        $this->authorize('update', $attendanceRecord);
        $validated = $request->validated();
        $attendanceRecord->update($validated);
        $attendanceRecord->load(['user', 'attendanceBreaks']);
        $breakTime = $attendanceRecord->calculateTotalBreakTime();
        $totalTime = $attendanceRecord->calculateTotalTime();
        $attendanceRecord->update([
            'total_break_time' => $breakTime,
            'total_time' => $totalTime,
        ]);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(AttendanceRecord $attendanceRecord): Response
    {
        $this->authorize('delete', $attendanceRecord);
        $attendanceRecord->delete();

        return response()->noContent();
    }
}
