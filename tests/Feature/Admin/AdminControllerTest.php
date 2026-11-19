<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::forceCreate([
            'name' => '管理者ユーザー',
            'email' => 'admin-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'admin_status' => true,
            'email_verified_at' => now(),
        ]);
    }

    /** @test */
    public function その日になされた全ユーザーの勤怠情報が正確に確認できる(): void
    {
        $admin = $this->createAdmin();
        $today = Carbon::today()->toDateString();
        $yesterday = Carbon::yesterday()->toDateString();

        $user1 = User::factory()->create(['name' => '山田 太郎']);
        $user2 = User::factory()->create(['name' => '佐藤 花子']);
        $otherDayUser = User::factory()->create(['name' => '鈴木 一郎']);

        AttendanceRecord::factory()->create([
            'user_id' => $user1->id,
            'date' => $today,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $user2->id,
            'date' => $today,
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ]);
        // 前日のデータ（当日一覧には出ない想定）
        AttendanceRecord::factory()->create([
            'user_id' => $otherDayUser->id,
            'date' => $yesterday,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.index'));

        $response->assertStatus(200);
        $response->assertSee('山田 太郎');
        $response->assertSee('佐藤 花子');
        $response->assertDontSee('鈴木 一郎');
    }

    /** @test */
    public function 遷移した際に現在の日付が表示される(): void
    {
        $admin = $this->createAdmin();
        $now = Carbon::parse('2026-11-19 10:00:00');
        Carbon::setTestNow($now);

        $response = $this->actingAs($admin)->get(route('admin.index'));

        $response->assertStatus(200);
        // Blade側の表示フォーマットに合わせて調整してください（例: '2026/11/19' や '2026-11-19' や '11月19日'）
        $response->assertSee($now->format('Y/m/d'));

        Carbon::setTestNow(); // リセット
    }

    /** @test */
    public function 前日を押下した時に前の日の勤怠情報が表示される(): void
    {
        $admin = $this->createAdmin();
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();

        $user = User::factory()->create(['name' => '前日 太郎', 'admin_status' => false]);
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $yesterday->toDateString(),
            'clock_in' => '08:45:00',
            'clock_out' => '17:45:00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.index', [
            'date' => $yesterday->toDateString(),
        ]));

        $response->assertStatus(200);
        $response->assertSee('前日 太郎');
        $response->assertSee('08:45');
    }

    /** @test */
    public function 翌日を押下した時に次の日の勤怠情報が表示される(): void
    {
        $admin = $this->createAdmin();
        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();

        $user = User::factory()->create(['name' => '翌日 花子', 'admin_status' => false]);
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $tomorrow->toDateString(),
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.index', [
            'date' => $tomorrow->toDateString(),
        ]));

        $response->assertStatus(200);
        $response->assertSee('翌日 花子');
        $response->assertSee('10:00');
    }

    /** @test */
    public function 勤怠詳細画面に表示されるデータが選択したものになっている(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['name' => '詳細 確認太郎', 'admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-19',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務の備考',
        ]);

        $response = $this->actingAs($admin)->get(route('attendance.show', $attendance->id));

        $response->assertStatus(200);
        $response->assertSee('詳細 確認太郎');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('通常勤務の備考');
    }

    /** @test */
    public function 出勤時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)
            ->from(route('attendance.show', $attendance->id))
            ->post(route('attendance.submit', $attendance->id), [
                'new_clock_in' => '19:00',
                'new_clock_out' => '18:00',
                'comment' => '修正理由あり',
            ]);

        $response->assertRedirect(route('attendance.show', $attendance->id));
        $response->assertSessionHasErrors();

        $followUp = $this->actingAs($admin)->get(route('attendance.show', $attendance->id));
        $followUp->assertSee('出勤時間もしくは退勤時間が不適切な値です');
    }

    /** @test */
    public function 休憩開始時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)
            ->from(route('attendance.show', $attendance->id))
            ->post(route('attendance.submit', $attendance->id), [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['18:30'],
                'new_break_out' => ['19:00'],
                'comment' => '修正理由あり',
            ]);

        $response->assertRedirect(route('attendance.show', $attendance->id));
        $response->assertSessionHasErrors();

        $followUp = $this->actingAs($admin)->get(route('attendance.show', $attendance->id));
        $followUp->assertSee('休憩時間が不適切な値です');
    }

    /** @test */
    public function 休憩終了時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)
            ->from(route('attendance.show', $attendance->id))
            ->post(route('attendance.submit', $attendance->id), [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['17:00'],
                'new_break_out' => ['18:30'],
                'comment' => '修正理由あり',
            ]);

        $response->assertRedirect(route('attendance.show', $attendance->id));
        $response->assertSessionHasErrors();

        $followUp = $this->actingAs($admin)->get(route('attendance.show', $attendance->id));
        $followUp->assertSee('休憩時間もしくは退勤時間が不適切な値です');
    }

    /** @test */
    public function 備考欄が未入力の場合エラーメッセージが表示される(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)
            ->from(route('attendance.show', $attendance->id))
            ->post(route('attendance.submit', $attendance->id), [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'comment' => '',
            ]);

        $response->assertRedirect(route('attendance.show', $attendance->id));
        $response->assertSessionHasErrors(['comment']);

        $followUp = $this->actingAs($admin)->get(route('attendance.show', $attendance->id));
        $followUp->assertSee('備考を記入してください');
    }
}
