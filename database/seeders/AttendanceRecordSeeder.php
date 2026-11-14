<?php

namespace Database\Seeders;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $user1 = User::where('email', 'user1@example.com')->first();
        $user2 = User::where('email', 'user2@example.com')->first();

        if (! $user1) {
            return;
        }

        $now = Carbon::now();

        // 【過去5ヶ月】各月平日15日（計75日）の通常勤務（9:00-18:00）
        for ($i = 5; $i >= 1; $i--) {
            $monthDate = $now->copy()->subMonths($i)->startOfMonth();
            $createdCount = 0;

            while ($createdCount < 15) {
                if (! $monthDate->isWeekend()) {
                    $this->createRecordWithBreak(
                        $user1->id,
                        $monthDate->format('Y-m-d'),
                        '09:00:00',
                        '18:00:00',
                        '08:00:00',
                        '01:00:00'
                    );
                    $createdCount++;
                }
                $monthDate->addDay();
            }
        }

        // 【当月】17日分のパターン作成 ＆ シャッフルでバラけさせる
        $currentMonthDate = $now->copy()->startOfMonth();
        $patterns = array_merge(
            array_fill(0, 10, ['in' => '09:00:00', 'out' => '18:00:00', 'total' => '08:00:00']),
            array_fill(0, 3, ['in' => '09:00:00', 'out' => '20:00:00', 'total' => '10:00:00']),
            array_fill(0, 2, ['in' => '09:30:00', 'out' => '18:00:00', 'total' => '07:30:00']),
            array_fill(0, 1, ['in' => '09:00:00', 'out' => '17:00:00', 'total' => '07:00:00']),
            array_fill(0, 1, ['in' => '08:00:00', 'out' => '21:00:00', 'total' => '12:00:00'])
        );

        shuffle($patterns); // 日付の偏りをなくすためにシャッフル

        foreach ($patterns as $p) {
            while ($currentMonthDate->isWeekend()) {
                $currentMonthDate->addDay();
            }

            $this->createRecordWithBreak(
                $user1->id,
                $currentMonthDate->format('Y-m-d'),
                $p['in'],
                $p['out'],
                $p['total'],
                '01:00:00'
            );

            $currentMonthDate->addDay();
        }

        // 【user2】の軽い過去データ作成
        if ($user2) {
            $user2Date = $now->copy()->subMonths(1)->startOfMonth();
            for ($d = 0; $d < 10; $d++) {
                if (! $user2Date->isWeekend()) {
                    $this->createRecordWithBreak(
                        $user2->id,
                        $user2Date->format('Y-m-d'),
                        '09:00:00',
                        '18:00:00',
                        '08:00:00',
                        '01:00:00'
                    );
                }
                $user2Date->addDay();
            }
        }
    }

    /**
     * シーダー専用の作成ヘルパー（モデルを汚さない）
     */
    private function createRecordWithBreak($userId, $date, $clockIn, $clockOut, $totalTime, $totalBreakTime)
    {
        $attendance = AttendanceRecord::create([
            'user_id' => $userId,
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
            'total_time' => $totalTime,
            'total_break_time' => $totalBreakTime,
        ]);

        AttendanceBreak::create([
            'attendance_record_id' => $attendance->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);
    }
}
