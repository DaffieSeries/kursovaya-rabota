<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_is_available_to_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Войти');
    }

    public function test_user_can_login_and_is_sent_to_favorites(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('favorites.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_wrong_password_returns_an_error(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Неверный e-mail или пароль.']);

        $this->assertGuest();
    }
}
