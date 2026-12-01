<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $email = 'user@test.ru'): User
    {
        return User::create(['email' => $email, 'password' => Hash::make('oldpass123'), 'role' => 'youth']);
    }

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('href="' . route('password.request') . '"', false);
    }

    public function test_reset_link_is_sent_in_russian(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->get(route('password.request'))->assertOk()->assertSee('Отправить ссылку');
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'user@test.ru'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user) {
            $mail = $n->toMail($user);
            $this->assertSame('Восстановление пароля — МОЛОД07', $mail->subject);
            $this->assertSame('Сбросить пароль', $mail->actionText);
            $this->assertStringContainsString('/reset-password/' . $n->token, $mail->actionUrl);
            $this->assertStringContainsString('email=user%40test.ru', $mail->actionUrl);

            return true;
        });
    }

    public function test_rendered_email_has_no_english_boilerplate(): void
    {
        $user = $this->user();
        $html = (string) (new ResetPasswordNotification('tok'))->toMail($user)->render();

        $this->assertStringContainsString('Здравствуйте!', $html);
        $this->assertStringContainsString('Если кнопка «Сбросить пароль» не работает', $html);
        $this->assertStringContainsString('Все права защищены.', $html);
        $this->assertStringNotContainsString('Regards', $html);
        $this->assertStringNotContainsString('trouble clicking', $html);
    }

    public function test_unknown_email_gets_the_same_answer_and_no_mail(): void
    {
        Notification::fake();
        $this->user();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'nobody@test.ru'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_user_can_reset_password_with_valid_token_and_other_sessions_end(): void
    {
        config(['session.driver' => 'database']); // production uses database sessions
        $user = $this->user();
        $user->setRememberToken('old-remember-token');
        $user->save();
        DB::table('sessions')->insert([
            'id' => 'old-session', 'user_id' => $user->id, 'ip_address' => '1.1.1.1',
            'user_agent' => 'x', 'payload' => '', 'last_activity' => time(),
        ]);
        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()->assertSee('Новый пароль')->assertSee('value="user@test.ru"', false);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'user@test.ru',
            'password' => 'brandnew456',
            'password_confirmation' => 'brandnew456',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('brandnew456', $fresh->password));
        $this->assertNotSame('old-remember-token', $fresh->getRememberToken());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->count(), 'token must be single-use');

        $this->post(route('login.post'), ['email' => 'user@test.ru', 'password' => 'brandnew456']);
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_bad_or_reused_token_is_rejected(): void
    {
        $user = $this->user();

        $this->from(route('password.reset', ['token' => 'bad']))->post(route('password.update'), [
            'token' => 'bad', 'email' => 'user@test.ru',
            'password' => 'brandnew456', 'password_confirmation' => 'brandnew456',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('oldpass123', $user->fresh()->password));
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->user();
        $token = \Illuminate\Support\Facades\Password::createToken($user);
        $this->travel(61)->minutes();

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'user@test.ru',
            'password' => 'brandnew456', 'password_confirmation' => 'brandnew456',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('oldpass123', $user->fresh()->password));
    }

    public function test_new_password_rules(): void
    {
        $user = $this->user();
        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'user@test.ru', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');
        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'user@test.ru', 'password' => 'brandnew456', 'password_confirmation' => 'other4567',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('oldpass123', $user->fresh()->password));
    }

    public function test_mail_failure_shows_friendly_error(): void
    {
        $this->user();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'user@test.ru'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_request_form_is_rate_limited(): void
    {
        Notification::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.email'), ['email' => "x$i@test.ru"])->assertRedirect();
        }
        $this->post(route('password.email'), ['email' => 'x9@test.ru'])->assertStatus(429);
    }

    public function test_logged_in_user_is_redirected_away(): void
    {
        $this->actingAs($this->user())->get(route('password.request'))->assertRedirect();
    }
}
