<?php

namespace Tests\Feature\Admin;

use App\Models\Species;
use App\Models\User;
use Database\Seeders\ReptileGuideSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpeciesImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReptileGuideSeeder::class);
        Storage::fake('public');
    }

    private function payload(Species $species, array $overrides = []): array
    {
        $guide = $species->careGuide;

        return array_merge([
            'common_name' => $species->common_name,
            'scientific_name' => $species->scientific_name,
            'slug' => $species->slug,
            'category_id' => $species->category_id,
            'difficulty_level' => $species->difficulty_level,
            'activity_type' => $species->activity_type,
            'adult_size_cm' => $species->adult_size_cm,
            'lifespan_years' => $species->lifespan_years,
            'description' => $species->description,
            'enclosure_type' => $guide->enclosure_type,
            'min_length_cm' => $guide->min_length_cm,
            'min_width_cm' => $guide->min_width_cm,
            'min_height_cm' => $guide->min_height_cm,
            'temp_warm_min' => $guide->temp_warm_min,
            'temp_warm_max' => $guide->temp_warm_max,
            'temp_cool_min' => $guide->temp_cool_min,
            'temp_cool_max' => $guide->temp_cool_max,
            'humidity_min' => $guide->humidity_min,
            'humidity_max' => $guide->humidity_max,
            'uvb_required' => $guide->uvb_required ? '1' : '0',
            'uvb_rating' => $guide->uvb_rating,
            'diet_summary' => $guide->diet_summary,
            'substrate_notes' => $guide->substrate_notes,
        ], $overrides);
    }

    public function test_cover_is_stored_on_create(): void
    {
        $category = \App\Models\Category::query()->firstOrFail();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.species.store'), $this->payload(Species::first(), [
                'common_name' => 'Аксолотль',
                'scientific_name' => 'Ambystoma mexicanum',
                'slug' => 'axolotl',
                'category_id' => $category->id,
                'image' => UploadedFile::fake()->image('axolotl.png', 600, 400),
            ]))
            ->assertRedirect(route('admin.species.index'))
            ->assertSessionHasNoErrors();

        $species = Species::where('slug', 'axolotl')->firstOrFail();

        $this->assertNotNull($species->image_path);
        $this->assertStringStartsWith('species/', $species->image_path);
        Storage::disk('public')->assertExists($species->image_path);
        $this->assertNotNull($species->careGuide);
    }

    public function test_replacing_cover_deletes_old_file(): void
    {
        Storage::disk('public')->put('species/old-cover.jpg', 'old-bytes');

        $species = Species::where('slug', 'leopard-gecko')->firstOrFail();
        $species->update(['image_path' => 'species/old-cover.jpg']);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.species.update', $species), $this->payload($species, [
                'image' => UploadedFile::fake()->image('new-cover.png', 600, 400),
            ]))
            ->assertSessionHasNoErrors();

        $fresh = $species->fresh();

        Storage::disk('public')->assertMissing('species/old-cover.jpg');
        Storage::disk('public')->assertExists($fresh->image_path);
        $this->assertNotSame('species/old-cover.jpg', $fresh->image_path);
    }

    public function test_update_without_new_image_keeps_existing_cover(): void
    {
        Storage::disk('public')->put('species/keep.jpg', 'bytes');

        $species = Species::where('slug', 'crested-gecko')->firstOrFail();
        $species->update(['image_path' => 'species/keep.jpg']);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.species.update', $species), $this->payload($species))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists('species/keep.jpg');
        $this->assertSame('species/keep.jpg', $species->fresh()->image_path);
    }
}
