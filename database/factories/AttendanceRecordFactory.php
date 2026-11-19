<?php

namespace Database\Factories;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $day = 0;

        return [
            'user_id' => User::factory(),
            'date' => now()->startOfMonth()->addDays($day++)->toDateString(),
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ];
    }

    /**
     * 出勤中（出勤はあるが退勤はまだ）の状態
     */
    public function working(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now()->toDateString(),
            'clock_in' => '09:00',
            'clock_out' => null,
        ]);
    }

    // 指定した「〇ヶ月前」のデータを作るステート
    public function monthsAgo(int $months): static
    {
        $targetDate = now()->subMonths($months);

        return $this->state(fn (array $attributes) => [
            'date' => fake()->dateTimeBetween(
                $targetDate->copy()->startOfMonth(),
                $targetDate->copy()->endOfMonth()
            )->format('Y-m-d'),
            'total_break_time' => '01:00',
            'total_time' => '08:00',
        ]);
    }

    // 今月の遅刻データ
    public function lateThisMonth(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now()->startOfMonth()->toDateString(), // 今月
            'clock_in' => '09:30',
            'clock_out' => '18:00',
            'total_break_time' => '01:00',
            'total_time' => '07:30',
        ]);
    }

    // 今月の早退データ
    public function earlyLeaveThisMonth(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now()->startOfMonth()->toDateString(), // 今月
            'clock_in' => '09:00:00',
            'clock_out' => '17:00:00',
            'total_break_time' => '01:00',
            'total_time' => '07:00',
        ]);
    }

    // 今月の長時間労働データ
    public function longHoursThisMonth(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now()->startOfMonth()->toDateString(), // 今月
            'clock_in' => '08:00:00',
            'clock_out' => '20:00:00',
            'total_break_time' => '01:00',
            'total_time' => '11:00',
        ]);
    }
}
