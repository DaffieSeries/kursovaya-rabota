<?php

namespace Tests\Feature\Admin;

use App\Models\CareGuide;
use App\Models\Category;
use App\Models\EquipmentItem;
use App\Models\Species;
use App\Models\User;
use Database\Seeders\ReptileGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpeciesCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReptileGuideSeeder::class);
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function payload(array $overrides = []): array
    {
        $category = Category::query()->firstOrFail();
        $equipment = EquipmentItem::query()->take(2)->get();

        return array_merge([
            'common_name' => 'Гребенчатый тритон',
            'scientific_name' => 'Triturus cristatus',
            'slug' => '',
            'category_id' => $category->id,
            'difficulty_level' => 'medium',
            'activity_type' => 'nocturnal',
            'adult_size_cm' => 15,
            'lifespan_years' => 9,
            'description' => 'Полуводный вид, требует сушу и водоём.',
            'enclosure_type' => 'aquaterrarium',
            'min_length_cm' => 60,
            'min_width_cm' => 40,
            'min_height_cm' => 30,
            'temp_warm_min' => 22,
            'temp_warm_max' => 25,
            'temp_cool_min' => 16,
            'temp_cool_max' => 19,
            'humidity_min' => 60,
            'humidity_max' => 80,
            'uvb_required' => '1',
            'uvb_rating' => 'UVB 2.0',
            'diet_summary' => 'Дождевые черви, мотыль, крупный мотыль.',
            'substrate_notes' => 'Кокосовое волокно и sphagnum.',
            'equipment' => [
                $equipment[0]->id => ['id' => $equipment[0]->id, 'is_mandatory' => '1', 'comment' => 'Обязательно.'],
                $equipment[1]->id => ['id' => $equipment[1]->id, 'comment' => 'По желанию.'],
            ],
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.species.index'))->assertRedirect(route('login'));
        $this->get(route('admin.species.create'))->assertRedirect(route('login'));
        $this->post(route('admin.species.store'), [])->assertRedirect(route('login'));
    }

    public function test_regular_users_get_forbidden(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('admin.species.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.species.create'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.home'))->assertForbidden();
    }

    public function test_admin_link_is_hidden_for_regular_users(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('species.index'))
            ->assertOk()
            ->assertDontSee(route('admin.species.index'), false)
            ->assertDontSee('Админка');
    }

    public function test_admin_link_is_visible_for_admins(): void
    {
        $this->actingAs($this->admin())
            ->get(route('species.index'))
            ->assertOk()
            ->assertSee(route('admin.species.index'), false)
            ->assertSee('Админка');
    }

    public function test_admin_root_redirects_to_species(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertRedirect('/admin/species');
    }

    public function test_admin_can_open_the_panel(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.species.index'))
            ->assertOk()
            ->assertSee('Виды')
            ->assertSee('Добавить вид')
            ->assertSee('Пятнистый эублефар')
            ->assertSee('На сайт');

        $this->actingAs($this->admin())->get(route('admin.species.create'))->assertOk()->assertSee('Оборудование чек-листа');
    }

    public function test_admin_can_create_species_with_care_guide_and_equipment(): void
    {
        $payload = $this->payload(['live_food_required' => '1']);
        $equipment = collect($payload['equipment'])->keyBy('id');

        $response = $this->actingAs($this->admin())
            ->post(route('admin.species.store'), $payload);

        $response->assertRedirect(route('admin.species.index'));
        $response->assertSessionHas('status');

        $species = Species::where('scientific_name', 'Triturus cristatus')->firstOrFail();

        // Str::slug транслитерирует кириллицу: «Гребенчатый тритон» → grebencatyi-triton.
        $this->assertSame('grebencatyi-triton', $species->slug);
        $this->assertDatabaseHas('care_guides', [
            'species_id' => $species->id,
            'enclosure_type' => 'aquaterrarium',
            'temp_warm_min' => 22,
            'uvb_required' => true,
            'uvb_rating' => 'UVB 2.0',
            'live_food_required' => true,
        ]);
        $this->assertSame(2, $species->equipment()->count());
        $this->assertTrue((bool) $species->equipment()->wherePivot('is_mandatory', true)->exists());
        $this->assertDatabaseHas('species_equipment', [
            'species_id' => $species->id,
            'equipment_item_id' => $equipment->keys()->first(),
            'is_mandatory' => true,
        ]);
    }

    public function test_slug_is_generated_and_made_unique(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.species.store'), $this->payload());
        $this->actingAs($admin)->post(route('admin.species.store'), $this->payload([
            'scientific_name' => 'Triturus vulgaris',
        ]));

        $this->assertTrue(Species::where('slug', 'grebencatyi-triton')->exists());
        $this->assertTrue(Species::where('slug', 'grebencatyi-triton-2')->exists());
    }

    public function test_validation_rejects_negative_and_incorrect_temperatures_and_sizes(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.species.store'), $this->payload([
                'temp_warm_min' => -5,
                'temp_cool_max' => 40,
                'humidity_min' => 90,
                'humidity_max' => 50,
                'min_length_cm' => 3,
                'adult_size_cm' => 0,
            ]))
            ->assertSessionHasErrors([
                'temp_warm_min',
                'temp_cool_max',
                'humidity_max',
                'min_length_cm',
                'adult_size_cm',
            ]);

        $this->assertDatabaseMissing('species', ['scientific_name' => 'Triturus cristatus']);
    }

    public function test_validation_enforces_temperature_order(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.species.store'), $this->payload([
                'temp_warm_min' => 30,
                'temp_warm_max' => 24,
                'temp_cool_min' => 26,
            ]))
            ->assertSessionHasErrors(['temp_warm_max', 'temp_cool_max']);
    }

    public function test_admin_can_update_species_and_replace_the_cover(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('species/old.jpg', 'old');

        $species = Species::where('slug', 'leopard-gecko')->firstOrFail();
        $species->update(['image_path' => 'species/old.jpg']);

        $response = $this->actingAs($this->admin())->put(
            route('admin.species.update', $species),
            $this->payload([
                'common_name' => $species->common_name,
                'scientific_name' => $species->scientific_name,
                'adult_size_cm' => 24,
            ])
        );

        $response->assertRedirect(route('admin.species.index'));
        $this->assertEquals(24, $species->fresh()->adult_size_cm);
        $this->assertEquals(2, $species->fresh()->equipment()->count());
        $this->assertSame(1, CareGuide::where('species_id', $species->id)->count());
    }

    public function test_admin_can_delete_species_and_its_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('species/gecko.jpg', 'image');

        $species = Species::where('slug', 'leopard-gecko')->firstOrFail();
        $species->update(['image_path' => 'species/gecko.jpg']);
        $speciesId = $species->id;

        $this->actingAs($this->admin())
            ->delete(route('admin.species.destroy', $species))
            ->assertRedirect(route('admin.species.index'));

        $this->assertDatabaseMissing('species', ['id' => $speciesId]);
        $this->assertDatabaseMissing('care_guides', ['species_id' => $speciesId]);
        $this->assertDatabaseMissing('species_equipment', ['species_id' => $speciesId]);
        $this->assertDatabaseMissing('favorites', ['species_id' => $speciesId]);
        Storage::disk('public')->assertMissing('species/gecko.jpg');
    }
}
