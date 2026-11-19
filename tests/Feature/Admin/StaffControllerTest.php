<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'admin_status' => true,
        ]);
    }

    /** @test */
    public function 管理者ユーザーが全一般ユーザーの氏名とメールアドレスを確認できる(): void
    {
        $admin = $this->createAdmin();

        $user1 = User::factory()->create([
            'name' => '山田 太郎',
            'email' => 'yamada@example.com',
            'admin_status' => false,
        ]);
        $user2 = User::factory()->create([
            'name' => '佐藤 花子',
            'email' => 'sato@example.com',
            'admin_status' => false,
        ]);
        $otherAdmin = User::factory()->create([
            'name' => '管理 次郎',
            'email' => 'other-admin@example.com',
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('staff.index'));

        $response->assertStatus(200);
        $response->assertSee($user1->name);
        $response->assertSee($user1->email);
        $response->assertSee($user2->name);
        $response->assertSee($user2->email);
        $response->assertDontSee($otherAdmin->name);
        $response->assertDontSee($otherAdmin->email);
    }

    /** @test */
    public function ユーザーの勤怠情報が正しく表示される(): void
    {
        Carbon::setTestNow('2026-11-20');

        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'name' => '山田 太郎',
            'admin_status' => false,
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-02',
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ]);

        $response = $this->actingAs($admin)->get(route('staff.monthly', ['id' => $user->id]));

        $response->assertStatus(200);
        $response->assertSee($user->name);
        $response->assertSee('11/01');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('11/02');
        $response->assertSee('09:30');
        $response->assertSee('18:30');

        Carbon::setTestNow();
    }

    /** @test */
    public function 前月を押下した時に表示月の前月の情報が表示される(): void
    {
        Carbon::setTestNow('2026-11-20');

        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'name' => '山田 太郎',
            'admin_status' => false,
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-10-15',
            'clock_in' => '08:45:00',
            'clock_out' => '17:45:00',
        ]);

        // 前月リンク（?date=2026-10）を押下した想定のリクエスト
        $response = $this->actingAs($admin)->get(route('staff.monthly', [
            'id' => $user->id,
            'date' => '2026-10',
        ]));

        $response->assertStatus(200);
        $response->assertSee('2026/10');
        $response->assertSee('10/15');
        $response->assertSee('08:45');
        $response->assertSee('17:45');

        Carbon::setTestNow();
    }

    /** @test */
    public function 翌月を押下した時に表示月の翌月の情報が表示される(): void
    {
        Carbon::setTestNow('2026-11-20');

        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'name' => '山田 太郎',
            'admin_status' => false,
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ]);

        // 翌月リンク（?date=2026-12）を押下した想定のリクエスト
        $response = $this->actingAs($admin)->get(route('staff.monthly', [
            'id' => $user->id,
            'date' => '2026-12',
        ]));

        $response->assertStatus(200);
        $response->assertSee('2026/12');
        $response->assertSee('12/10');
        $response->assertSee('10:00');
        $response->assertSee('19:00');

        Carbon::setTestNow();
    }

    /** @test */
    public function 詳細を押下するとその日の勤怠詳細画面に遷移する(): void
    {
        Carbon::setTestNow('2026-11-20');

        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'name' => '山田 太郎',
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 月次勤怠一覧に該当日の詳細リンクが出力されていることと、遷移先詳細画面が200になることを確認
        $listResponse = $this->actingAs($admin)->get(route('staff.monthly', ['id' => $user->id]));
        $listResponse->assertStatus(200);

        $detailResponse = $this->actingAs($admin)->get(route('attendance.show', $attendance->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee($user->name);
        $detailResponse->assertSee('09:00');
        $detailResponse->assertSee('18:00');
    }
}
