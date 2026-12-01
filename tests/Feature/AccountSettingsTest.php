<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeUser(string $role, string $email = 'user@test'): User
    {
        $user = User::create(['email' => $email, 'password' => Hash::make('oldpass123'), 'role' => $role]);
        match ($role) {
            'youth' => $user->youthProfile()->create(['name' => 'Иван', 'l_name' => 'Иванов']),
            'admin' => $user->adminsProfile()->create(['name' => 'Админ', 'l_name' => 'Главный']),
            'partner' => $user->partnersProfile()->create(['org_name' => 'ООО Тест']),
        };

        return $user;
    }

    public function test_avatar_menu_says_profile_for_youth_and_management_for_others(): void
    {
        $this->actingAs($this->makeUser('youth', 'y@test'))->get(route('settings'))
            ->assertOk()->assertSee('<span>Профиль</span>', false)->assertDontSee('<span>Управление</span>', false);

        $this->actingAs($this->makeUser('admin', 'a@test'))->get(route('settings'))
            ->assertOk()->assertSee('<span>Управление</span>', false)->assertDontSee('<span>Профиль</span>', false);

        $this->actingAs($this->makeUser('partner', 'p@test'))->get(route('settings'))
            ->assertOk()->assertSee('<span>Управление</span>', false)->assertDontSee('<span>Профиль</span>', false);
    }

    public function test_sidebar_settings_link_points_to_settings_page_for_every_role(): void
    {
        foreach (['youth', 'admin', 'partner'] as $role) {
            $html = $this->actingAs($this->makeUser($role, "$role@test"))->get(route('settings'))->assertOk()->getContent();
            $this->assertMatchesRegularExpression(
                '#href="' . preg_quote(route('settings'), '#') . '"\s+class="[^"]*bg-primary/10[^"]*">.*?<span>Настройки</span>#s',
                $html,
                "Active «Настройки» link missing for $role"
            );
            $this->assertStringContainsString('Сменить логин', $html);
            $this->assertStringContainsString('Сменить пароль', $html);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('settings'))->assertRedirect(route('login'));
        $this->put(route('settings.password'), [])->assertRedirect(route('login'));
    }

    public function test_user_can_change_email_and_log_in_with_it(): void
    {
        $user = $this->makeUser('youth');

        $this->actingAs($user)->from(route('settings'))
            ->put(route('settings.email'), ['email' => 'New@Test.ru', 'current_password' => 'oldpass123'])
            ->assertRedirect(route('settings'))
            ->assertSessionHas('success');

        $this->assertSame('new@test.ru', $user->fresh()->email);

        auth()->logout();
        $this->post(route('login'), ['email' => 'new@test.ru', 'password' => 'oldpass123']);
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_email_change_requires_correct_password_and_unique_email(): void
    {
        $this->makeUser('youth', 'taken@test');
        $user = $this->makeUser('youth', 'me@test');

        $this->actingAs($user)->put(route('settings.email'), ['email' => 'new@test', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('settings.email'), ['email' => 'taken@test', 'current_password' => 'oldpass123'])
            ->assertSessionHasErrors('email');
        $this->actingAs($user)->put(route('settings.email'), ['email' => 'not-an-email', 'current_password' => 'oldpass123'])
            ->assertSessionHasErrors('email');

        $this->assertSame('me@test', $user->fresh()->email);
    }

    public function test_user_can_change_password(): void
    {
        $user = $this->makeUser('partner');

        $this->actingAs($user)->from(route('settings'))->put(route('settings.password'), [
            'current_password' => 'oldpass123',
            'password' => 'brandnew456',
            'password_confirmation' => 'brandnew456',
        ])->assertRedirect(route('settings'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('brandnew456', $user->fresh()->password));
    }

    public function test_password_change_validation(): void
    {
        $user = $this->makeUser('admin');
        $cases = [
            'wrong current' => [['current_password' => 'nope', 'password' => 'brandnew456', 'password_confirmation' => 'brandnew456'], 'current_password'],
            'too short' => [['current_password' => 'oldpass123', 'password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'mismatch' => [['current_password' => 'oldpass123', 'password' => 'brandnew456', 'password_confirmation' => 'other4567'], 'password'],
            'same as old' => [['current_password' => 'oldpass123', 'password' => 'oldpass123', 'password_confirmation' => 'oldpass123'], 'password'],
        ];

        foreach ($cases as $name => [$data, $field]) {
            $this->actingAs($user)->put(route('settings.password'), $data)->assertSessionHasErrors($field);
            $this->assertTrue(Hash::check('oldpass123', $user->fresh()->password), "Password changed on: $name");
        }
    }

    public function test_passwords_are_not_echoed_back_after_failed_submit(): void
    {
        $user = $this->makeUser('youth');

        $this->actingAs($user)->from(route('settings'))->put(route('settings.password'), [
            'current_password' => 'secret-guess', 'password' => 'brandnew456', 'password_confirmation' => 'x',
        ]);

        $this->get(route('settings'))->assertDontSee('secret-guess')->assertDontSee('brandnew456');
    }
}
