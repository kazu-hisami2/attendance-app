<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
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

    /**
     * 休憩時間の合計を秒単位で算出する
     *
     * @return int
     */
    public function calculateTotalBreakSeconds(): int
    {
        return $this->attendanceBreaks
            ->filter(fn ($break) => $break->break_in && $break->break_out)
            ->sum(fn ($break) => Carbon::parse($break->break_in)
            ->diffInSeconds(Carbon::parse($break->break_out)));
    }

    /**
     * 休憩時間の合計を「H:i:s」形式で返す
     *
     * @return string
     */
    public function calculateTotalBreakTime(): string
    {
        return gmdate('H:i:s', $this->calculateTotalBreakSeconds());
    }

    /**
     * 休憩時間を差し引いた実働時間を「H:i:s」形式で算出する
     *
     * @return string
     */
    public function calculateTotalTime(): string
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
    public function getTotalBreakTimeAttribute($value): string
    {
        // DBにすでに保存されている（退勤済など）ならそれを返す
        if ($value) {
            return $value;
        }

        // まだ保存されていない（勤務中など）ならその場で計算して返す
        return gmdate('H:i:s', $this->calculateTotalBreakSeconds());
    }

    // 1日の勤務時間の計算（退勤前でも動的に計算できるようにする）
    public function getTotalTimeAttribute($value): string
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

    /**
     * 指定月の日別勤怠一覧データを整形して返す
     *
     * レコードが存在しない日付も枠として含め、1日〜末日まで配列化する。
     *
     * @param  int  $userId
     * @param  Carbon  $startDate  対象月の月初日時
     * @return array<int, array<string, mixed>>
     */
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
        $formattedAttendanceRecords = collect(CarbonPeriod::create($startDate, $endDate))
            ->map(function (Carbon $day) use ($attendanceRecords) {
            $dateStr = $day->format('Y-m-d');
            $record = $attendanceRecords->get($dateStr);

            return [
                'id' => $record?->id,
                'date' => $day->format('m/d').'('.$day->isoFormat('ddd').')',
                'clock_in' => $record?->clock_in ? Carbon::parse($record->clock_in)->format('H:i') : null,
                'clock_out' => $record?->clock_out ? Carbon::parse($record->clock_out)->format('H:i') : null,
                'total_break_time' => $record?->total_break_time,
                'total_time' => $record?->total_time,
            ];
        })
        ->all();

        return $formattedAttendanceRecords;
    }

    /**
     * 勤怠詳細画面向けの表示用データを整形して返す
     *
     * @return array<string, mixed>
     */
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

    /**
     * 勤怠データと休憩データをまとめて更新する
     *
     * 既存休憩はインデックス順に更新し、新規入力分は追加作成する。
     *
     * @param  array<string, mixed>  $data     勤怠レコードの更新データ
     * @param  array<string, mixed>  $inputs   フォーム入力値
     * @return void
     */
    public function updateWithBreaks(array $data, array $inputs): void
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
     *
     * summary（合計・平均時間）、monthlyTrend（月別推移）、anomalies（当月異常検知件数）を返す。
     *
     * @param  int  $userId
     * @return array{
     *     summary: array{total_work_minutes: int, total_overtime_minutes: int, avg_work_minutes: int},
     *     monthlyTrend: array<int, array{month: string, work_minutes: int, overtime_minutes: int}>,
     *     anomalies: array{late_count: int, early_leave_count: int, long_work_count: int}
     * }
     */
    public static function getReportData(int $userId): array
    {
        $now = Carbon::now();
        $startDate = $now->copy()->subMonths(5)->startOfMonth();
        $endDate = $now->copy()->endOfMonth();
        $currentMonthKey = $now->format('Y-m');
        $standardMinutes = 480;

        // 1. 取得したレコードに「労働時間（分）」と「残業時間（分）」を付与
        $records = self::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->filter(fn ($record) => ! empty($record->total_time))
            ->map(function ($record) use ($standardMinutes) {
                $parts = explode(':', $record->total_time);
                $workMinutes = ((int) ($parts[0] ?? 0) * 60) + (int) ($parts[1] ?? 0);
                $overtimeMinutes = max(0, $workMinutes - $standardMinutes);

                $record->work_minutes = $workMinutes;
                $record->overtime_minutes = $overtimeMinutes;

                return $record;
            });

        // 2. 年月（Y-m）ごとにグループ化
        $recordsByMonth = $records->groupBy(
            fn ($record) => Carbon::parse($record->date)->format('Y-m')
        );

        // 3. 過去6ヶ月分の月別推移を作成
        $monthlyTrend = collect(range(5, 0))
            ->map(function (int $monthsAgo) use ($now, $recordsByMonth) {
                $targetMonth = $now->copy()->subMonths($monthsAgo);
                $monthKey = $targetMonth->format('Y-m');
                $monthRecords = $recordsByMonth->get($monthKey, collect());

                return [
                    'month' => $targetMonth->format('n月'),
                    'work_minutes' => (int) $monthRecords->sum('work_minutes'),
                    'overtime_minutes' => (int) $monthRecords->sum('overtime_minutes'),
                ];
            })
            ->values()
            ->all();

        // 4. 全体サマリー（過去6ヶ月）
        $totalWorkMinutes = (int) $records->sum('work_minutes');
        $totalOvertimeMinutes = (int) $records->sum('overtime_minutes');
        $totalWorkDays = $records->count();
        $avgWorkMinutes = $totalWorkDays > 0 ? intdiv($totalWorkMinutes, $totalWorkDays) : 0;

        // 5. 今月分の異常検知
        $currentMonthRecords = $recordsByMonth->get($currentMonthKey, collect());

        $lateCount = $currentMonthRecords
            ->filter(fn ($record) => ! empty($record->clock_in) && substr($record->clock_in, 0, 5) > '09:00')
            ->count();

        $earlyLeaveCount = $currentMonthRecords
            ->filter(fn ($record) => ! empty($record->clock_out) && substr($record->clock_out, 0, 5) < '18:00')
            ->count();

        $longWorkCount = $currentMonthRecords
            ->filter(fn ($record) => $record->work_minutes > 600)
            ->count();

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
