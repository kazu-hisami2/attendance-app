<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'comment',
        'total_time',
        'total_break_time',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceBreaks()
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    public function attendanceCorrectRequests()
    {
        return $this->hasMany(AttendanceCorrectRequest::class);
    }

    // 休憩の秒数合算ヘルパー
    public function calculateTotalBreakSeconds()
    {
        $totalSeconds = 0;
        foreach ($this->attendanceBreaks as $break) {
            if ($break->break_in && $break->break_out) {
                $totalSeconds += Carbon::parse($break->break_in)
                    ->diffInSeconds(Carbon::parse($break->break_out));
            }
        }

        return $totalSeconds;
    }

    // 1日の休憩時間のフォーマッタ
    public function calculateTotalBreakTime()
    {
        return gmdate('H:i:s', $this->calculateTotalBreakSeconds());
    }

    // 1日の勤務時間の計算ヘルパー
    public function calculateTotalTime($clockOutTime)
    {
        $workSeconds = Carbon::parse($this->clock_in)
            ->diffInSeconds(Carbon::parse($clockOutTime));

        $netSeconds = max(0, $workSeconds - $this->calculateTotalBreakSeconds());

        return gmdate('H:i:s', $netSeconds);
    }

    // 月次勤怠一覧配列のフォーマッタ
    public static function getMonthlyAttendanceRecords(int $userId, Carbon $startDate): array
    {
        $endDate = $startDate->copy()->endOfMonth();

        $attendanceRecords = self::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->date)->format('Y-m-d');
            });

        $formattedAttendanceRecords = [];

        for ($day = $startDate->copy(); $day->lte($endDate); $day->addDay()) {
            $dateStr = $day->format('Y-m-d');

            if (isset($attendanceRecords[$dateStr])) {
                $record = $attendanceRecords[$dateStr];
                $formattedAttendanceRecords[] = [
                    'id' => $record->id,
                    'date' => $day->format('m/d').'('.$day->isoFormat('ddd').')',
                    'clock_in' => $record->clock_in ? Carbon::parse($record->clock_in)->format('H:i') : null,
                    'clock_out' => $record->clock_out ? Carbon::parse($record->clock_out)->format('H:i') : null,
                    'total_break_time' => $record->total_break_time,
                    'total_time' => $record->total_time,
                ];
            } else {
                $formattedAttendanceRecords[] = [
                    'id' => null,
                    'date' => $day->format('m/d').'('.$day->isoFormat('ddd').')',
                    'clock_in' => null,
                    'clock_out' => null,
                    'total_break_time' => null,
                    'total_time' => null,
                ];
            }
        }

        return $formattedAttendanceRecords;
    }

    // 勤怠詳細情報のフォーマッタ
    public function getDetailData(): array
    {
        return [
            'id' => $this->id,
            'year' => Carbon::parse($this->date)->format('Y年'),
            'date' => Carbon::parse($this->date)->format('m月d日'),
            'clock_in' => $this->clock_in ? Carbon::parse($this->clock_in)->format('H:i') : '',
            'clock_out' => $this->clock_out ? Carbon::parse($this->clock_out)->format('H:i') : '',
            'comment' => $this->comment,

            // 休憩データ
            'breaks' => $this->attendanceBreaks->map(function ($break) {
                return [
                    'break_in' => $break->break_in ? Carbon::parse($break->break_in)->format('H:i') : '',
                    'break_out' => $break->break_out ? Carbon::parse($break->break_out)->format('H:i') : '',
                ];
            })->toArray(),

            // 承認待ちの申請
            'application' => $this->attendanceCorrectRequests()->where('status', 1)->first(),
        ];
    }
}
