<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // ==========================================
    // ● ユーザー登録機能（一般ユーザー）
    // ==========================================

    /** @test */
    public function 名前が未入力の場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('register'), [
            'name' => '',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertInvalid([
            'name' => 'お名前を入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function メールアドレスが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'テストユーザー',
            'email' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertInvalid([
            'email' => 'メールアドレスを入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function パスワードが8文字未満の場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'pass', // 8文字未満
            'password_confirmation' => 'pass',
        ]);

        $response->assertInvalid([
            'password' => 'パスワードは8文字以上で入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function パスワードが一致しない場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different_password', // 不一致
        ]);

        $response->assertInvalid([
            'password' => 'パスワードと一致しません',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function パスワードが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertInvalid([
            'password' => 'パスワードを入力してください',
        ]);
        $this->assertGuest();
    }

    /** @test */
    public function フォームに内容が入力されていた場合、データが正常に保存される(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
        ]);
        $this->assertAuthenticated();
    }
}
