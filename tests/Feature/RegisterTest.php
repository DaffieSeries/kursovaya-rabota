<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = [
        'name' => 'Мария',
        'email' => 'keeper@example.test',
        'password' => 'example-password',
        'password_confirmation' => 'example-password',
    ];

    public function test_guest_can_register_and_sign_in_again_without_admin_rights(): void
    {
        $this->get(route('login'))->assertSee(route('register'));
        $this->get(route('register'))->assertOk()->assertSee('Повторите пароль');
        $this->post(route('register.store'), self::ACCOUNT + ['is_admin' => true])
            ->assertRedirect(route('favorites.index'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check(self::ACCOUNT['password'], $user->password));
        $this->assertFalse($user->is_admin);
        $this->get(route('admin.species.index'))->assertForbidden();
        $this->post(route('logout'));
        $this->post(route('login.store'), self::ACCOUNT)->assertRedirect(route('favorites.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_duplicate_email_does_not_sign_in_or_change_existing_account(): void
    {
        $user = User::factory()->create(['email' => self::ACCOUNT['email']]);
        $this->post(route('register.store'), self::ACCOUNT)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame($user->password, User::sole()->password);
    }

    public function test_invalid_data_and_mismatched_passwords_are_rejected(): void
    {
        $this->post(route('register.store'), ['name' => '', 'email' => 'bad', 'password' => '123'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post(route('register.store'), ['password_confirmation' => 'different'] + self::ACCOUNT)
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }
}
