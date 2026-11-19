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

    public function applications()
    {
        return $this->hasMany(Application::class);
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
    public function calculateTotalTime()
    {
        if (! $this->clock_out) {
            return '00:00:00';
        }

        $workSeconds = Carbon::parse($this->clock_in)
            ->diffInSeconds(Carbon::parse($this->clock_out));

        $netSeconds = max(0, $workSeconds - $this->calculateTotalBreakSeconds());

        return gmdate('H:i:s', $netSeconds);
    }

    // 1日の休憩時間のフォーマッタ（退勤前でも動的に計算できるようにする）
    public function getTotalBreakTimeAttribute($value)
    {
        // DBにすでに保存されている（退勤済など）ならそれを返す
        if ($value) {
            return $value;
        }

        // まだ保存されていない（勤務中など）ならその場で計算して返す
        return gmdate('H:i:s', $this->calculateTotalBreakSeconds());
    }

    // 1日の勤務時間の計算（退勤前でも動的に計算できるようにする）
    public function getTotalTimeAttribute($value)
    {
        if ($value) {
            return $value;
        }

        if (! $this->clock_in || ! $this->clock_out) {
            return '00:00:00';
        }

        $workSeconds = Carbon::parse($this->clock_in)
            ->diffInSeconds(Carbon::parse($this->clock_out));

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
            'application' => $this->applications()->where('status', 1)->first(),
        ];
    }

    // 勤怠データと休憩データをまとめて更新・再計算する共通処理
    public function updateWithBreaks(array $data, array $inputs)
    {
        // 勤怠の基本情報を更新
        $this->update($data);

        // 既存の休憩データをインデックス順に取得
        $existingBreaks = $this->attendanceBreaks->values();

        $breakIns = $inputs['new_break_in'] ?? [];
        $breakOuts = $inputs['new_break_out'] ?? [];

        // 休憩データの更新・新規作成ループ
        foreach ($breakIns as $index => $breakIn) {
            $breakOut = $breakOuts[$index] ?? null;

            if (isset($existingBreaks[$index])) {
                $existingBreaks[$index]->update([
                    'break_in' => $breakIn,
                    'break_out' => $breakOut,
                ]);
            } else {
                if (! empty($breakIn)) {
                    AttendanceBreak::create([
                        'user_id' => $this->user_id,
                        'attendance_record_id' => $this->id,
                        'break_in' => $breakIn,
                        'break_out' => $breakOut,
                    ]);
                }
            }
        }
    }

    /**
     * 過去6ヶ月の勤怠レポートデータを集計して返す
     */
    public static function getReportData(int $userId): array
    {
        $now = Carbon::now();
        $startDate = $now->copy()->subMonths(5)->startOfMonth(); // 過去6ヶ月の開始月
        $endDate = $now->copy()->endOfMonth();

        // 過去6ヶ月分のレコードを一括取得
        $records = self::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $totalWorkMinutes = 0;
        $totalOvertimeMinutes = 0;
        $totalWorkDays = 0; // 平均労働時間（日あたり）の計算用
        $monthlyTrend = [];

        $lateCount = 0;
        $earlyLeaveCount = 0;
        $longWorkCount = 0;

        // 過去6ヶ月分を古い月から順に、または直近に向かってループ
        for ($i = 5; $i >= 0; $i--) {
            $targetMonth = $now->copy()->subMonths($i);
            $monthKey = $targetMonth->format('Y-m');
            $monthLabel = $targetMonth->format('n月');

            // 該当月のレコードを抽出
            $monthRecords = $records->filter(function ($record) use ($monthKey) {
                return Carbon::parse($record->date)->format('Y-m') === $monthKey;
            });

            $monthWorkMinutes = 0;
            $monthOvertimeMinutes = 0;

            foreach ($monthRecords as $record) {
                if ($record->total_time) {
                    // total_time ("H:i:s" または "H:i") を「分」に変換
                    $parts = explode(':', $record->total_time);
                    $hours = intval($parts[0] ?? 0);
                    $minutes = intval($parts[1] ?? 0);
                    $workMinutes = ($hours * 60) + $minutes;

                    $monthWorkMinutes += $workMinutes;
                    $totalWorkMinutes += $workMinutes;
                    $totalWorkDays++;

                    // 残業時間の計算（例：1日8時間＝480分を超える分を残業とする場合）
                    $standardMinutes = 480;
                    if ($workMinutes > $standardMinutes) {
                        $overtime = $workMinutes - $standardMinutes;
                        $monthOvertimeMinutes += $overtime;
                        $totalOvertimeMinutes += $overtime;
                    }

                    // 今月（直近月）の場合のみ異常検知をカウント
                    if ($monthKey === $now->format('Y-m')) {
                        // 始業 09:00 より遅い出勤
                        if ($record->clock_in && substr($record->clock_in, 0, 5) > '09:00') {
                            $lateCount++;
                        }
                        // 終業 18:00 より早い退勤
                        if ($record->clock_out && substr($record->clock_out, 0, 5) < '18:00') {
                            $earlyLeaveCount++;
                        }
                        // 長時間労働（1日10時間＝600分超）
                        if ($workMinutes > 600) {
                            $longWorkCount++;
                        }
                    }
                }
            }

            $monthlyTrend[] = [
                'month' => $monthLabel,
                'work_minutes' => $monthWorkMinutes,
                'overtime_minutes' => $monthOvertimeMinutes,
            ];
        }

        // 平均労働時間 / 日（総労働時間 ÷ 出勤日数）
        $avgWorkMinutes = $totalWorkDays > 0 ? intval($totalWorkMinutes / $totalWorkDays) : 0;

        return [
            'summary' => [
                'total_work_minutes' => $totalWorkMinutes,
                'total_overtime_minutes' => $totalOvertimeMinutes,
                'avg_work_minutes' => $avgWorkMinutes,
            ],
            'monthlyTrend' => $monthlyTrend,
            'anomalies' => [
                'late_count' => $lateCount,
                'early_leave_count' => $earlyLeaveCount,
                'long_work_count' => $longWorkCount,
            ],
        ];
    }
}
