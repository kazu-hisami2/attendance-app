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
        $users = User::whereIn('email', [
            'user1@example.com',
            'user2@example.com',
        ])->get();

        if ($users->isEmpty()) {
            return;
        }

        $now = Carbon::now();

        foreach ($users as $user) {
            $this->seedPastMonths($user->id, $now);
            $this->seedCurrentMonth($user->id, $now);
        }
    }

    /**
     * 過去5ヶ月：各月平日15日（計75日）の通常勤務データ作成
     */
    private function seedPastMonths(int $userId, Carbon $now): void
    {
        for ($i = 5; $i >= 1; $i--) {
            $monthDate = $now->copy()->subMonths($i)->startOfMonth();
            $createdCount = 0;

            while ($createdCount < 15) {
                if (! $monthDate->isWeekend()) {
                    $this->createRecordWithBreak(
                        $userId,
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
    }

    /**
     * 当月：17日分のパターン作成（ユーザーごとにシャッフル）
     */
    private function seedCurrentMonth(int $userId, Carbon $now): void
    {
        $currentMonthDate = $now->copy()->startOfMonth();
        $patterns = array_merge(
            array_fill(0, 10, ['in' => '09:00:00', 'out' => '18:00:00', 'total' => '08:00:00']),
            array_fill(0, 3, ['in' => '09:00:00', 'out' => '20:00:00', 'total' => '10:00:00']),
            array_fill(0, 2, ['in' => '09:30:00', 'out' => '18:00:00', 'total' => '07:30:00']),
            array_fill(0, 1, ['in' => '09:00:00', 'out' => '17:00:00', 'total' => '07:00:00']),
            array_fill(0, 1, ['in' => '08:00:00', 'out' => '21:00:00', 'total' => '12:00:00'])
        );

        shuffle($patterns);

        foreach ($patterns as $p) {
            while ($currentMonthDate->isWeekend()) {
                $currentMonthDate->addDay();
            }

            $this->createRecordWithBreak(
                $userId,
                $currentMonthDate->format('Y-m-d'),
                $p['in'],
                $p['out'],
                $p['total'],
                '01:00:00'
            );

            $currentMonthDate->addDay();
        }
    }

    /**
     * 統計ダミーデータの作成ヘルパー
     */
    private function createRecordWithBreak(int $userId, string $date, string $clockIn, string $clockOut, string $totalTime, string $totalBreakTime): void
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
