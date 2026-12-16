<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EquipmentItem;
use App\Models\Species;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Re-running the seeders must not hit unique constraints.
     */
    public function test_seeders_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);

        $first = [
            'categories' => Category::count(),
            'species' => Species::count(),
            'equipment' => EquipmentItem::count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, [
            'categories' => Category::count(),
            'species' => Species::count(),
            'equipment' => EquipmentItem::count(),
        ]);

        $this->assertSame(1, User::where('email', 'test@example.com')->count());
        $this->assertSame(1, Species::where('slug', 'crested-gecko')->count());
        $this->assertDatabaseCount('care_guides', Species::count());
        $this->assertSame(0, Species::query()->whereDoesntHave('careGuide')->count());
    }

    public function test_seeded_admin_user_has_admin_flag(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertTrue($admin->is_admin);
    }

    public function test_seeder_adds_the_new_species(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([
            'bearded-dragon', 'blue-tongued-skink', 'dyeing-poison-frog', 'madagascar-day-gecko',
            'maisovyi-poloz', 'avstraliiskaya-belaya-kvaksha', 'traurnyi-gekkon',
            'iglistyi-triton', 'yemenskiy-hameleon',
        ] as $slug) {
            $this->assertDatabaseHas('species', ['slug' => $slug]);
        }

        $this->assertDatabaseHas('categories', ['slug' => 'snakes', 'name' => 'Змеи']);
        $this->assertDatabaseHas('equipment_items', ['name' => 'Сетчатый террариум для хамелеона 60×45×90 см']);
        $this->assertDatabaseHas('equipment_items', ['name' => 'Аквариумный фильтр']);
        $this->assertDatabaseHas('equipment_items', ['name' => 'Капельная поилка']);
    }

    public function test_new_species_have_mandatory_equipment(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['maisovyi-poloz', 'avstraliiskaya-belaya-kvaksha', 'traurnyi-gekkon',
            'iglistyi-triton', 'yemenskiy-hameleon'] as $slug) {
            $species = Species::where('slug', $slug)->firstOrFail();

            $this->assertNotNull($species->careGuide, "У {$slug} нет CareGuide.");
            $this->assertGreaterThan(0, $species->equipment()->wherePivot('is_mandatory', true)->count(), "У {$slug} нет обязательного оборудования.");
            $this->assertGreaterThan(
                $species->equipment()->wherePivot('is_mandatory', true)->count(),
                $species->equipment()->count(),
                "У {$slug} должно быть и рекомендованное оборудование.",
            );
        }
    }
}
