<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // ==========================================
    // ● ログイン認証機能（一般ユーザー）
    // ==========================================

    /** @test */
    public function ログイン時_メールアドレスが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('login'), [
            'email' => '',
            'password' => 'password123',
        ]);

        $response->assertInvalid([
            'email' => 'メールアドレスを入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function ログイン時_パスワードが未入力の場合、バリデーションメッセージが表示される(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => '',
        ]);

        $response->assertInvalid([
            'password' => 'パスワードを入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function ログイン時_登録内容と一致しない場合、バリデーションメッセージが表示される(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'wrong@example.com', // 存在しないメアド
            'password' => 'password123',
        ]);

        $response->assertInvalid([
            'email' => 'ログイン情報が登録されていません',
        ]);
        $this->assertGuest();
    }

    // ==========================================
    // ● ログイン認証機能（管理者）
    // ==========================================

    /** @test */
    public function 管理者ログイン時_メールアドレスが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('admin.login'), [
            'email' => '',
            'password' => 'password123',
        ]);

        $response->assertInvalid([
            'email' => 'メールアドレスを入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function 管理者ログイン時_パスワードが未入力の場合、バリデーションメッセージが表示される(): void
    {
        User::forceCreate([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => 'admin@example.com',
            'password' => '',
        ]);

        $response->assertInvalid([
            'password' => 'パスワードを入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function 管理者ログイン時_登録内容と一致しない場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('admin.login'), [
            'email' => 'wrong_admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertInvalid([
            'email' => 'ログイン情報が登録されていません',
        ]);
        $this->assertGuest();
    }
}
