<?php

namespace Tests\Feature;

use App\Models\Species;
use App\Models\User;
use Database\Seeders\ReptileGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReptileGuideSeeder::class);
    }

    public function test_guests_are_redirected_to_login_from_favorites(): void
    {
        $this->get(route('favorites.index'))->assertRedirect(route('login'));

        $this->post(route('favorites.toggle', 'leopard-gecko'))->assertRedirect(route('login'));
    }

    public function test_guest_button_links_to_login(): void
    {
        $this->get(route('species.index'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('favorites/toggle');
    }

    public function test_toggle_attaches_and_detaches_as_json(): void
    {
        $user = User::factory()->create();
        $species = Species::where('slug', 'leopard-gecko')->firstOrFail();

        $this->actingAs($user)
            ->postJson(route('favorites.toggle', $species))
            ->assertOk()
            ->assertExactJson([
                'attached' => true,
                'species_id' => $species->id,
                'favorites_count' => 1,
            ]);

        $this->assertTrue($user->favorites()->whereKey($species->id)->exists());

        $this->actingAs($user)
            ->postJson(route('favorites.toggle', $species))
            ->assertOk()
            ->assertJson(['attached' => false, 'favorites_count' => 0]);

        $this->assertFalse($user->favorites()->whereKey($species->id)->exists());
    }

    public function test_toggle_without_json_redirects_back_with_status_message(): void
    {
        $user = User::factory()->create();
        $species = Species::where('slug', 'crested-gecko')->firstOrFail();

        $this->actingAs($user)
            ->from(route('species.show', $species))
            ->post(route('favorites.toggle', $species))
            ->assertRedirect(route('species.show', $species))
            ->assertSessionHas('status');

        $this->assertTrue($user->favorites()->whereKey($species->id)->exists());
    }

    public function test_species_page_renders_favorited_state_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $species = Species::where('slug', 'leopard-gecko')->firstOrFail();
        $user->favorites()->attach($species);

        $this->actingAs($user)
            ->get(route('species.show', $species))
            ->assertOk()
            ->assertSee(route('favorites.toggle', $species))
            ->assertSee('В избранном');
    }

    public function test_favorites_page_lists_saved_species_and_budget(): void
    {
        $user = User::factory()->create();

        $gecko = Species::where('slug', 'leopard-gecko')->firstOrFail();
        $frog = Species::where('slug', 'red-eyed-tree-frog')->firstOrFail();

        $user->favorites()->sync([$gecko->id, $frog->id]);

        $this->actingAs($user)
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSee('Пятнистый эублефар')
            ->assertSee('Красноглазая квакша')
            ->assertSee('Ориентировочная стоимость запуска всех выбранных террариумов')
            // 3 700 ₽ (эублефар) + 10 700 ₽ (квакша)
            ->assertViewHas('startBudget', 14400);
    }

    public function test_favorites_page_shows_empty_state(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSee('Вы пока не добавили ни одного питомца в закладки')
            ->assertSee('Перейти в каталог');
    }

    public function test_logout_requires_auth(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('species.index'));

        $this->assertGuest();
    }
}
