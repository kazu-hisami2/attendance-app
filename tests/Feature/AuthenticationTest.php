<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\VerifyEmail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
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


    // ==========================================
    // ★ メール認証機能
    // ==========================================

    /** @test */
    public function 会員登録後、認証メールが送信される(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'テストユーザー',
            'email' => 'verify@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'verify@example.com')->first();

        Notification::assertSentTo(
            $user,
            VerifyEmail::class
        );
    }

    /** @test */
    public function メール認証誘導画面で認証はこちらからボタンを押下するとメール認証サイトに遷移する(): void
    {
        $user = User::factory()->unverified()->create();

        // 認証誘導画面へのアクセス
        $response = $this->actingAs($user)->get('/email/verify');

        $response->assertStatus(200);
    }

    /** @test */
    public function メール認証サイトのメール認証を完了すると勤怠登録画面に遷移する(): void
    {
        $user = User::factory()->unverified()->create();

        // 署名付きのメール認証URLを生成
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        // 認証URLへアクセス
        $response = $this->actingAs($user)->get($verificationUrl);

        // 勤怠登録画面(/attendance)にリダイレクトされることを確認
        $response->assertRedirect('/attendance?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
