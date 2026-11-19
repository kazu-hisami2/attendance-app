<?php

namespace Tests\Feature\User;

use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceRecordControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 現在の日時情報が_u_iと同じ形式で出力されている(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.clockView'));

        $response->assertStatus(200);
        $response->assertSee(Carbon::now()->format('Y年m月d日'));
        $response->assertSee(Carbon::now()->format('H:i'));
    }

    /** @test */
    public function 勤務外の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.clockView'));

        $response->assertStatus(200);
        $this->assertEquals('勤務外', $user->fresh()->attendance_status);
        $response->assertSee('勤務外');
    }

    /** @test */
    public function 出勤中の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('attendance.clockView'));

        $response->assertStatus(200);
        $this->assertEquals('出勤中', $user->fresh()->attendance_status);
        $response->assertSee('出勤中');
    }

    /** @test */
    public function 休憩中の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();

        $attendance = AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);
        $attendance->attendanceBreaks()->create(['break_in' => '12:00:00']);

        $response = $this->actingAs($user)->get(route('attendance.clockView'));
        $response->assertStatus(200);
        $this->assertEquals('休憩中', $user->fresh()->attendance_status);
        $response->assertSee('休憩中');
    }

    /** @test */
    public function 退勤済の場合、勤怠ステータスが正しく表示される(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
        ]);

        $response = $this->actingAs($user)->get(route('attendance.clockView'));

        $response->assertStatus(200);
        $this->assertEquals('退勤済', $user->fresh()->attendance_status);
        $response->assertSee('退勤済');
    }

    /** @test */
    public function 出勤ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();

        // 出勤ボタンが出ていることを確認
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('出勤');

        // 打刻処理（action: clock_in）を実行
        $response = $this->actingAs($user)->post(route('attendance.clock', [
            'action' => 'clock_in',
        ]));

        $response->assertRedirect();
        $this->assertEquals('出勤中', $user->fresh()->attendance_status);
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('出勤中');
    }

    /** @test */
    public function 出勤は一日一回のみできる(): void
    {
        $user = User::factory()->create();

        // 勤務中のデータを用意
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
        ]);

        $this->assertEquals('退勤済', $user->fresh()->attendance_status);
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertDontSee('出勤');
    }

    /** @test */
    public function 出勤時刻が勤怠一覧画面で確認できる(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('attendance.clock', [
            'action' => 'clock_in',
        ]));
        $record = $user->todayAttendanceRecord();
        $timeString = substr($record->clock_in, 0, 5);

        $response = $this->actingAs($user)->get(route('attendance.index'));
        $response->assertStatus(200);
        $response->assertSee($timeString); // 出勤時刻が一覧に表示されているのを検証
    }

    /** @test */
    public function 休憩ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);

        // 休憩入ボタンが出ていることを確認
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('休憩入');

        // 休憩入り (break_in)の打刻
        $response = $this->actingAs($user)->post(route('attendance.clock', [
            'action' => 'break_in',
        ]));

        $response->assertRedirect();
        $this->assertEquals('休憩中', $user->fresh()->attendance_status);
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('休憩中');
    }

    /** @test */
    public function 休憩は一日に何回でもできる(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);

        // 1回目の休憩入・戻
        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_in']));
        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_out']));

        $this->travel(1)->seconds(); // 1秒進める

        // 2回目の休憩入ボタンが表示・実行できることを確認
        $response = $this->actingAs($user)->get(route('attendance.clockView'));
        $response->assertSee('休憩入'); // 「休憩入」ボタンが表示されている
    }

    /** @test */
    public function 休憩戻ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);
        // 休憩入
        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_in']));

        // 休憩戻ボタンが出ていることを確認
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('休憩戻');

        // 休憩戻 (break_out)
        $response = $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_out']));

        $response->assertRedirect();
        $this->assertEquals('出勤中', $user->fresh()->attendance_status);
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('出勤中');
    }

    /** @test */
    public function 休憩戻は一日に何回でもできる(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_in']));
        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_out']));

        $this->travel(1)->seconds(); // 1秒進める
        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_in']));

        // 2回目の休憩戻ボタンが表示・実行できることを確認
        $response = $this->actingAs($user)->get(route('attendance.clockView'));
        $response->assertSee('休憩戻'); // 「休憩戻」ボタンが表示されている
    }

    /** @test */
    public function 休憩時刻が勤怠一覧画面で確認できる(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_in']));
        $this->travel(1)->hours();
        $this->actingAs($user)->post(route('attendance.clock', ['action' => 'break_out']));

        // 勤怠一覧で休憩入りと休憩戻りの時刻を確認
        $response = $this->actingAs($user)->get(route('attendance.index'));
        $response->assertSee('1:00'); // 休憩時刻が1時間になっていることを確認
    }

    /** @test */
    public function 退勤ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->working()->create([
            'user_id' => $user->id,
        ]);

        // 退勤処理前に「退勤」ボタンがあることを確認
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('退勤');

        $response = $this->actingAs($user)->post(route('attendance.clock', [
            'action' => 'clock_out',
        ]));

        $response->assertRedirect();
        $this->assertEquals('退勤済', $user->fresh()->attendance_status);
        $this->actingAs($user)->get(route('attendance.clockView'))
            ->assertSee('退勤済');
    }

    /** @test */
    public function 退勤時刻が勤怠一覧画面で確認できる(): void
    {
        $user = User::factory()->create();

        // 出勤時刻を打刻
        $this->actingAs($user)->post(route('attendance.clock', [
            'action' => 'clock_in',
        ]));

        // 退勤時刻を打刻
        $this->actingAs($user)->post(route('attendance.clock', [
            'action' => 'clock_out',
        ]));

        $record = $user->todayAttendanceRecord();
        $timeString = substr($record->clock_out, 0, 5);

        $this->actingAs($user)->get(route('attendance.index'))
            ->assertSee($timeString);
    }

    /** @test */
    public function 自分が行った勤怠情報が全て表示されている(): void
    {
        $user = User::factory()->create();

        $dates = [
            '2026-11-01',
            '2026-11-02',
            '2026-11-03',
        ];

        $attendances = collect($dates)->map(fn (string $date) => AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]));

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);

        foreach ($attendances as $attendance) {
            $response->assertSee('09:00');
            $response->assertSee('18:00');
            // 画面上の日付表記に合わせてフォーマットを指定（例: 11/01）
            $response->assertSee($attendance->date->format('m/d'));
        }
    }

    /** @test */
    public function 勤怠一覧画面に遷移した際に現在の月が表示される(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.index'));

        $response->assertStatus(200);
        $response->assertSee(Carbon::now()->format('Y/n'));
    }

    /** @test */
    public function 前月を押下した時に表示月の前月の情報が表示される(): void
    {
        $user = User::factory()->create();

        $targetDate = Carbon::now()->subMonth()->startOfMonth()->addDays(4); // 先月の適当な日付
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $targetDate->toDateString(),
        ]);

        // コントローラー側が 'date' を期待しているので、キー名を 'date' に統一する
        $response = $this->actingAs($user)->get(route('attendance.index', [
            'date' => $targetDate->format('Y-m'),
        ]));

        $response->assertStatus(200);
        $response->assertSee(Carbon::now()->subMonth()->format('Y/n'));
        $response->assertSee($attendance->clock_in);
        $response->assertSee($attendance->clock_out);
    }

    /** @test */
    public function 翌月を押下した時に表示月の翌月の情報が表示される(): void
    {
        $user = User::factory()->create();

        $targetDate = Carbon::now()->addMonth()->startOfMonth()->addDays(4); // 先月の適当な日付
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $targetDate->toDateString(),
        ]);

        // こちらも 'date' に合わせる
        $response = $this->actingAs($user)->get(route('attendance.index', [
            'date' => $targetDate->format('Y-m'),
        ]));

        $response->assertStatus(200);
        $response->assertSee(Carbon::now()->addMonth()->format('Y/n'));
        $response->assertSee($attendance->clock_in);
        $response->assertSee($attendance->clock_out);
    }

    /** @test */
    public function 詳細を押下するとその日の勤怠詳細画面に遷移する(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('attendance.show', $attendance->id));
        $response->assertStatus(200); // 詳細画面に遷移することを確認
    }

    /** @test */
    public function 勤怠詳細画面の名前がログインユーザーの氏名になっている(): void
    {
        $user = User::factory()->create(['name' => '山田 太郎']);
        $attendance = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('attendance.show', $attendance->id));

        $response->assertStatus(200);
        $response->assertSee('山田 太郎');
    }

    /** @test */
    public function 勤怠詳細画面の日付が選択した日付になっている(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-15',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.show', $attendance->id));

        $response->assertStatus(200);
        $response->assertSee('2026年');
        $response->assertSee('11月15日');
    }

    /** @test */
    public function 「出勤・退勤」にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'clock_in' => '10:00',
            'clock_out' => '19:00',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.show', $attendance->id));

        $response->assertStatus(200);
        $response->assertSee('10:00');
        $response->assertSee('19:00');
    }

    /** @test */
    public function 「休憩」にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $user = User::factory()->create();
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);
        $break = AttendanceBreak::create([
            'attendance_record_id' => $attendance->id,
            'break_in' => '12:00',
            'break_out' => '13:00',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.show', $attendance->id));

        $response->assertStatus(200);
        $response->assertSee('12:00');
        $response->assertSee('13:00');
    }

    /** @test */
    public function ゲストはレポートページにアクセスできない(): void
    {
        $response = $this->get(route('attendance.report'));

        $response->assertRedirect('/login');
    }

    /** @test */
    public function 認証ユーザーの統計情報が正しく計算される(): void
    {
        $user = User::factory()->create();
        $startOfMonth = now()->startOfMonth();

        // 1. 今月のデータ（4件）
        // ① 通常勤務＋残業: 540分 (残業 60分)
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $startOfMonth->copy()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '19:00:00',
            'total_time' => '09:00:00',
        ]);

        // ② 遅刻データ: 450分 (残業 0分)
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $startOfMonth->copy()->addDay()->toDateString(),
            'clock_in' => '09:30:00', // 遅刻検知用
            'clock_out' => '18:00:00',
            'total_time' => '07:30:00',
        ]);

        // ③ 早退データ: 420分 (残業 0分)
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $startOfMonth->copy()->addDays(2)->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '17:00:00', // 早退検知用
            'total_time' => '07:00:00',
        ]);

        // ④ 長時間労働データ: 630分 (残業 150分)
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => $startOfMonth->copy()->addDays(3)->toDateString(),
            'clock_in' => '08:00:00',
            'clock_out' => '19:30:00',
            'total_time' => '10:30:00', // 長時間労働検知用 (>600)
        ]);

        // 2. 過去の月（先月）のデータ（1件）
        // ⑤ 先月の通常勤務: 480分 (残業 0分)
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => now()->subMonth()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'total_time' => '08:00:00',
        ]);

        // 3. レポート画面へアクセス
        $response = $this->actingAs($user)->get(route('attendance.report'));

        $response->assertStatus(200);

        // 4. 今月の異常値（anomalies）の検証
        $response->assertViewHas('anomalies', function ($anomalies) {
            return $anomalies['late_count'] === 1
                && $anomalies['early_leave_count'] === 1
                && $anomalies['long_work_count'] === 1;
        });

        // 5. サマリー（summary: 総労働、総残業、平均）の検証
        // 総労働: 540 + 450 + 420 + 630 + 480 = 2520分
        // 総残業: 60 + 0 + 0 + 150 + 0 = 210分
        // 出勤日数: 5日 → 平均: 2520 ÷ 5 = 504分
        $response->assertViewHas('summary', function ($summary) {
            return $summary['total_work_minutes'] === 2520
                && $summary['total_overtime_minutes'] === 210
                && $summary['avg_work_minutes'] === 504;
        });

        // 6. 過去6ヶ月トレンド（monthlyTrend）の検証
        $response->assertViewHas('monthlyTrend', function ($monthlyTrend) {
            $lastMonthLabel = now()->subMonth()->format('n月');
            $targetMonthData = collect($monthlyTrend)->firstWhere('month', $lastMonthLabel);

            // 先月のデータ（労働480分、残業0分）が正しくルーティングされているか
            return $targetMonthData !== null
                && $targetMonthData['work_minutes'] === 480
                && $targetMonthData['overtime_minutes'] === 0;
        });
    }

    /** @test */
    public function 勤怠記録がないユーザーで安全に処理される(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('attendance.report'));

        $response->assertStatus(200);

        $response->assertViewHas('anomalies', function ($anomalies) {
            return $anomalies['late_count'] === 0
                && $anomalies['early_leave_count'] === 0
                && $anomalies['long_work_count'] === 0;
        });

        // 5. サマリー（summary: 総労働、総残業、平均）の検証
        $response->assertViewHas('summary', function ($summary) {
            return $summary['total_work_minutes'] === 0
                && $summary['total_overtime_minutes'] === 0
                && $summary['avg_work_minutes'] === 0;
        });

        // 6. 過去6ヶ月トレンド（monthlyTrend）の検証
        $response->assertViewHas('monthlyTrend', function ($monthlyTrend) {
            $lastMonthLabel = now()->subMonth()->format('n月');
            $targetMonthData = collect($monthlyTrend)->firstWhere('month', $lastMonthLabel);

            // 先月のデータ（労働0分、残業0分）が正しくルーティングされているか
            return $targetMonthData !== null
                && $targetMonthData['work_minutes'] === 0
                && $targetMonthData['overtime_minutes'] === 0;
        });
    }
}
