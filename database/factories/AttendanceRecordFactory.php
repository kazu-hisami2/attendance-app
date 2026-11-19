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
        return [
            'user_id' => User::factory(),
            'date' => now()->toDateString(),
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
}
