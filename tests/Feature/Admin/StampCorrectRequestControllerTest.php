<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StampCorrectRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'admin_status' => true,
        ]);
    }

    /** @test */
    public function 承認待ちの修正申請が全て表示されている(): void
    {
        $admin = $this->createAdmin();

        $user1 = User::factory()->create(['name' => '山田 太郎', 'admin_status' => false]);
        $user2 = User::factory()->create(['name' => '佐藤 花子', 'admin_status' => false]);
        $user3 = User::factory()->create(['name' => '鈴木 一郎', 'admin_status' => false]);

        $attendance1 = AttendanceRecord::factory()->create(['user_id' => $user1->id, 'date' => '2026-11-10']);
        $attendance2 = AttendanceRecord::factory()->create(['user_id' => $user2->id, 'date' => '2026-11-11']);
        $attendance3 = AttendanceRecord::factory()->create(['user_id' => $user3->id, 'date' => '2026-11-12']);

        Application::create([
            'attendance_record_id' => $attendance1->id,
            'user_id' => $user1->id,
            'new_date' => '2026-11-10',
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '未承認申請A',
            'status' => 1,
        ]);
        Application::create([
            'attendance_record_id' => $attendance2->id,
            'user_id' => $user2->id,
            'new_date' => '2026-11-11',
            'new_clock_in' => '10:15',
            'new_clock_out' => '19:15',
            'comment' => '未承認申請B',
            'status' => 1,
        ]);
        Application::create([
            'attendance_record_id' => $attendance3->id,
            'user_id' => $user3->id,
            'new_date' => '2026-11-12',
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '承認済み申請C',
            'status' => 2,
        ]);

        $response = $this->actingAs($admin)->get(route('application.index'));

        $response->assertStatus(200);
        $response->assertViewHas('applications', function ($applications) {
            $pendingComments = collect($applications)
                ->where('status', 1)
                ->pluck('comment');

            return $pendingComments->contains('未承認申請A')
                && $pendingComments->contains('未承認申請B')
                && ! $pendingComments->contains('承認済み申請C');
        });
    }

    /** @test */
    public function 承認済みの修正申請が全て表示されている(): void
    {
        $admin = $this->createAdmin();

        $user1 = User::factory()->create(['name' => '山田 太郎', 'admin_status' => false]);
        $user2 = User::factory()->create(['name' => '佐藤 花子', 'admin_status' => false]);

        $attendance1 = AttendanceRecord::factory()->create([
            'user_id' => $user1->id,
            'date' => '2026-11-10',
        ]);
        $attendance2 = AttendanceRecord::factory()->create([
            'user_id' => $user2->id,
            'date' => '2026-11-11',
        ]);

        Application::create([
            'attendance_record_id' => $attendance1->id,
            'user_id' => $user1->id,
            'new_date' => '2026-11-10',
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '承認済み申請1',
            'status' => 2,
        ]);
        Application::create([
            'attendance_record_id' => $attendance2->id,
            'user_id' => $user2->id,
            'new_date' => '2026-11-11',
            'new_clock_in' => '10:30',
            'new_clock_out' => '19:30',
            'comment' => '承認済み申請2',
            'status' => 2,
        ]);

        $response = $this->actingAs($admin)->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertSee('山田 太郎');
        $response->assertSee('承認済み申請1');
        $response->assertSee('佐藤 花子');
        $response->assertSee('承認済み申請2');
    }

    /** @test */
    public function 修正申請の詳細内容が正しく表示されている(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['name' => '山田 太郎', 'admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-15',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = Application::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'new_date' => '2026-11-15',
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '電車遅延のため',
            'status' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('admin-application.show', ['id' => $application->id]));

        $response->assertStatus(200);
        $response->assertSee('山田 太郎');
        $response->assertSee('10:00');
        $response->assertSee('19:00');
        $response->assertSee('電車遅延のため');
    }

    /** @test */
    public function 修正申請の承認処理が正しく行われる(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['name' => '山田 太郎', 'admin_status' => false]);
        $attendance = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-15',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = Application::create([
            'attendance_record_id' => $attendance->id,
            'user_id' => $user->id,
            'new_date' => '2026-11-15',
            'new_clock_in' => '10:00',
            'new_clock_out' => '19:00',
            'comment' => '承認テスト理由',
            'status' => 1,
        ]);

        $response = $this->withoutExceptionHandling()
            ->actingAs($admin)
            ->post(route('application.approve', ['id' => $application->id]));

        $response = $this->actingAs($admin)->post(route('application.approve', ['id' => $application->id]));

        $response->assertStatus(302);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 2,
        ]);

        $attendance->refresh();
        $this->assertEquals('10:00', substr((string) $attendance->clock_in, 0, 5));
        $this->assertEquals('19:00', substr((string) $attendance->clock_out, 0, 5));
    }
}
