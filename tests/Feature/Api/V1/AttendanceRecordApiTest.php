<?php

namespace Tests\Feature\Api\V1;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceRecordApiTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 勤怠一覧がページネーション情報付きで取得できる(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->count(3)->fromStartOfMonth()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function 勤怠詳細にユーザーと休憩と修正申請が含まれて取得できる(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);

        $record->attendanceBreaks()->create([
            'attendance_record_id' => $record->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $response = $this->getJson("/api/v1/attendance-records/{$record->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $record->id)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'user',
                    'breaks',
                    'applications',
                ],
            ]);
    }

    /** @test */
    public function 存在しない_i_dの勤怠詳細を取得しようとすると404エラーになる(): void
    {
        $response = $this->getJson('/api/v1/attendance-records/99999');

        $response->assertStatus(404)
            ->assertExactJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }

    /** @test */
    public function 未認証で書き込み系_ap_iを実行すると401エラーになる(): void
    {
        $record = AttendanceRecord::factory()->create();

        $this->postJson('/api/v1/attendance-records', [])
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);

        $this->putJson("/api/v1/attendance-records/{$record->id}", [])
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);

        $this->deleteJson("/api/v1/attendance-records/{$record->id}")
            ->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    /** @test */
    public function 認証済みユーザーが正常なデータで勤怠を作成できる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // StoreAttendanceRecordRequest のルールに合わせてキー・値を調整
        $payload = [
            'date' => '2026-11-20',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ];

        $response = $this->postJson('/api/v1/attendance-records', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.date', '2026-11-20');

        $created = AttendanceRecord::where('user_id', $user->id)->first();
        $this->assertNotNull($created);
        $this->assertSame('2026-11-20', $created->date->format('Y-m-d'));

    }

    /** @test */
    public function 不正なデータで勤怠作成すると422と日本語バリデーションエラーが返る(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/attendance-records', ['clock_out' => '180000']);

        $response->assertStatus(422)->assertJsonStructure([
            'message',
            'errors' => [
                'date',
                'clock_in',
                'clock_out',
            ],
        ])
            ->assertJsonPath('errors.date.0', '勤怠日は必須です。')
            ->assertJsonPath('errors.clock_in.0', '出勤時刻は必須です。')
            ->assertJsonPath('errors.clock_out.0', '退勤時刻は HH:MM:SS 形式で指定してください。');
    }

    /** @test */
    public function 認証済みユーザーが自分の勤怠を更新でき存在しない_i_dは404になる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $record = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2026-11-20',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $updatePayload = [
            'date' => '2026-11-20',
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ];

        $this->putJson("/api/v1/attendance-records/{$record->id}", $updatePayload)
            ->assertStatus(200);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'clock_in' => '09:30:00',
        ]);

        $this->putJson('/api/v1/attendance-records/99999', $updatePayload)
            ->assertStatus(404);
    }

    /** @test */
    public function 認証済みユーザーが自分の勤怠を削除でき存在しない_i_dは404になる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $record = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->deleteJson("/api/v1/attendance-records/{$record->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $record->id,
        ]);

        $this->deleteJson('/api/v1/attendance-records/99999')
            ->assertStatus(404);
    }

    /** @test */
    public function 認証済みユーザーは自分の勤怠を更新・削除できる(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $record = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $updatePayload = [
            'date' => '2026-11-20',
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ];

        $this->putJson("/api/v1/attendance-records/{$record->id}", $updatePayload)
            ->assertStatus(200);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'clock_in' => '09:30:00',
        ]);

        $this->deleteJson("/api/v1/attendance-records/{$record->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $record->id,
        ]);
    }

    /** @test */
    public function 他ユーザーの勤怠を更新または削除しようとすると403エラーになる(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $otherRecord = AttendanceRecord::factory()->create([
            'user_id' => $otherUser->id,
            'date' => '2026-11-20',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->putJson("/api/v1/attendance-records/{$otherRecord->id}", [
            'date' => '2026-11-20',
            'clock_in' => '10:00:00',
            'clock_out' => '19:00:00',
        ])
            ->assertStatus(403)
            ->assertExactJson([
                'error' => 'この操作を実行する権限がありません。',
            ]);

        $this->deleteJson("/api/v1/attendance-records/{$otherRecord->id}")
            ->assertStatus(403)
            ->assertExactJson([
                'error' => 'この操作を実行する権限がありません。',
            ]);
    }
}
