<?php

namespace Tests\Feature\User;

use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StampCorrectRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 出勤時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);

        // 不正な時間（出勤が退勤より後）で修正リクエストを送信
        $response = $this->actingAs($user)->post(route('attendance.submit', $attendance->id), [
            'new_clock_in' => '19:00',
            'new_clock_out' => '18:00',
            'comment' => '修正の理由テスト',
        ]);

        $response->assertInvalid([
            'new_clock_in' => '出勤時間もしくは退勤時間が不適切な値です',
            'new_clock_out' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /** @test */
    public function 休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);

        // 不正な時間（休憩開始が退勤より後）で修正リクエストを送信
        $response = $this->actingAs($user)->post(route('attendance.submit', $attendance->id), [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '修正の理由テスト',
            'new_break_in' => ['19:00'],
            'new_break_out' => ['13:00'],
        ]);

        $response->assertInvalid([
            'new_break_in.0' => '休憩時間が不適切な値です',
            'new_break_out.0' => '休憩終了時間は休憩開始時間より後の時間を入力してください',
        ]);
    }

    /** @test */
    public function 休憩終了時間が退勤時間より後になっている場合、エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);

        // 不正な時間（休憩開始が退勤より後）で修正リクエストを送信
        $response = $this->actingAs($user)->post(route('attendance.submit', $attendance->id), [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '修正の理由テスト',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['19:00'],
        ]);

        $response->assertInvalid([
            'new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);
    }

    /** @test */
    public function 備考欄が未入力の場合のエラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('attendance.submit', $attendance->id), [
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'comment' => '', // 未入力
        ]);

        $response->assertInvalid([
            'comment' => '備考を記入してください',
        ]);
    }

    /** @test */
    public function 修正申請処理が実行される(): void
    {
        $user = User::factory()->create();
        $admin = User::forceCreate([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'admin_status' => true,
            'email_verified_at' => now(),
        ]);
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post(route('attendance.submit', $attendance->id), [
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '打刻の修正申請',
        ]);
        $application = Application::latest('id')->first();

        $response->assertRedirect();

        // 修正申請データがDBに登録されているか
        $this->assertDatabaseHas('applications', [
            'user_id' => $application->user_id,
            'attendance_record_id' => $application->attendance_record_id,
        ]);

        $indexResponse = $this->actingAs($admin)->get(route('application.index'));
        $indexResponse->assertSee($application->user->name); // 申請一覧にユーザー名が表示されている
        $showResponse = $this->actingAs($admin)->get(route('admin-application.show', $application->id));
        $showResponse->assertSee($application->user->name); // 承認画面にユーザー名が表示されている
    }

    /** @test */
    public function 承認待ちにログインユーザーが行った申請が全て表示されていること(): void
    {
        $user = User::factory()->create();
        $attendance1 = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-18',
        ]);
        $attendance2 = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-19',
        ]);

        $this->actingAs($user)->post(route('attendance.submit', $attendance1->id), [
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '確認用申請1',
        ]);
        $this->actingAs($user)->post(route('attendance.submit', $attendance2->id), [
            'new_clock_in' => '10:30',
            'new_clock_out' => '19:30',
            'comment' => '確認用申請2',
        ]);

        $response = $this->actingAs($user)->get(route('application.index'));

        $response->assertStatus(200);
        $response->assertSee('確認用申請1');
        $response->assertSee('確認用申請2');

        $response->assertViewHas('formattedApplications', function ($formattedApplications) {
            $pendingComments = collect($formattedApplications)
                ->where('approval_status', '承認待ち')
                ->pluck('comment');

            return $pendingComments->contains('確認用申請1')
                && $pendingComments->contains('確認用申請2');
        });
    }

    /** @test */
    public function 「承認済み」に管理者が承認した修正申請が全て表示されている(): void
    {
        $user = User::factory()->create();
        $admin = User::forceCreate([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'admin_status' => true,
            'email_verified_at' => now(),
        ]);
        $attendance1 = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-18',
        ]);
        $attendance2 = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-19',
        ]);

        $this->actingAs($user)->post(route('attendance.submit', $attendance1->id), [
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '確認用申請1',
        ]);
        $this->actingAs($user)->post(route('attendance.submit', $attendance2->id), [
            'new_clock_in' => '10:30',
            'new_clock_out' => '19:30',
            'comment' => '確認用申請2',
        ]);
        $this->actingAs($admin)->post(route('application.approve', $attendance1->id));

        $response = $this->actingAs($user)->get(route('application.index'));

        $response->assertStatus(200);
        $response->assertSee('確認用申請1');
        $response->assertSee('確認用申請2');

        $response->assertViewHas('formattedApplications', function ($formattedApplications) {
            $pendingComments = collect($formattedApplications)
                ->where('approval_status', '承認済み')
                ->pluck('comment');

            return $pendingComments->contains('確認用申請1');
        });

        $response->assertViewHas('formattedApplications', function ($formattedApplications) {
            $pendingComments = collect($formattedApplications)
                ->where('approval_status', '承認待ち')
                ->pluck('comment');

            return $pendingComments->contains('確認用申請2');
        });
    }

    /** @test */
    public function 各申請の詳細を押下すると勤怠詳細画面に遷移する(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('attendance.submit', $attendance->id), [
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '確認用申請',
        ]);

        $response = $this->actingAs($user)->get(route('staff-application.show', $attendance->id));
        $response->assertStatus(200);
        $response->assertSee('10:00');
        $response->assertSee('19:00');
        $response->assertSee('確認用申請');
    }
}
