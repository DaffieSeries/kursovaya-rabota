<?php

namespace Tests\Feature;

use App\Models\Species;
use Database\Seeders\ReptileGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpeciesCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReptileGuideSeeder::class);
    }

    public function test_home_redirects_to_catalog(): void
    {
        $this->get('/')->assertRedirect(route('species.index'));
    }

    public function test_catalog_lists_all_species(): void
    {
        $this->get(route('species.index'))
            ->assertOk()
            ->assertSee('Пятнистый эублефар')
            ->assertSee('Красноглазая квакша')
            ->assertSee('Eublepharis macularius');

        // Каталог постраничный, поэтому бананоед может оказаться на второй странице.
        $this->get(route('species.index', ['search' => 'бананоед']))
            ->assertOk()
            ->assertSee('Реснитчатый бананоед');
    }

    public function test_catalog_filters_by_difficulty(): void
    {
        $this->get(route('species.index', ['difficulty' => 'easy']))
            ->assertOk()
            ->assertViewHas('species', fn ($species) => $species->total() === Species::where('difficulty_level', 'easy')->count());
    }

    public function test_catalog_filters_by_activity_and_uvb(): void
    {
        $this->get(route('species.index', ['activity' => 'nocturnal', 'uvb' => 'required']))
            ->assertOk()
            ->assertViewHas('species', fn ($species) => $species->total() === 1
                && $species->first()->slug === 'red-eyed-tree-frog');
    }

    public function test_catalog_filters_by_category_and_search(): void
    {
        $this->get(route('species.index', ['category' => 'geckos', 'search' => 'бананоед']))
            ->assertOk()
            ->assertViewHas('species', fn ($species) => $species->total() === 1
                && $species->first()->slug === 'crested-gecko');
    }

    public function test_catalog_shows_empty_state(): void
    {
        $this->get(route('species.index', ['search' => 'несуществующий-вид']))
            ->assertOk()
            ->assertSee('Ничего не найдено');
    }

    public function test_catalog_rejects_invalid_filter_values(): void
    {
        $this->get(route('species.index', ['difficulty' => 'impossible']))
            ->assertSessionHasErrors(['difficulty' => 'Неверное значение поля «сложность».']);

        $this->get(route('species.index', ['category' => 'unknown-category']))
            ->assertSessionHasErrors('category');
    }

    public function test_catalog_avoids_n_plus_one_queries(): void
    {
        $this->get(route('species.index'))->assertOk();

        $queries = DB::connection()->getQueryLog();

        // Категории и care guides должны грузиться eager loading'ом, а не в цикле по карточкам.
        $this->assertLessThanOrEqual(5, count($queries), implode("\n", array_column($queries, 'query')));
    }

    public function test_species_page_shows_care_card_and_start_budget(): void
    {
        $this->get(route('species.show', 'leopard-gecko'))
            ->assertOk()
            ->assertSee('Пятнистый эублефар')
            ->assertSee('Eublepharis macularius')
            ->assertSee('Обязательное оборудование')
            ->assertSee('Рекомендованное и дополнительное')
            ->assertSee('Распечатать')
            ->assertViewHas('startBudget', 3700);
    }

    public function test_lifespan_is_pluralized_on_species_page(): void
    {
        // 20 лет — не «20 год» и не «20 года».
        $this->get(route('species.show', 'leopard-gecko'))->assertSee('20 лет');

        // 6 лет у хамелеона.
        $this->get(route('species.show', 'yemenskiy-hameleon'))->assertSee('6 лет');

        // 10 лет у траурного геккона — раньше выводилось «10 года».
        $this->get(route('species.show', 'traurnyi-gekkon'))->assertSee('10 лет')->assertDontSee('10 года');

        // 12 лет у тритона — бывшее исключение 11–14.
        $this->get(route('species.show', 'iglistyi-triton'))->assertSee('12 лет');
    }

    public function test_catalog_counter_is_pluralized(): void
    {
        // В сидере 12 видов: 12 попадает в исключение 11–14.
        $this->get(route('species.index'))
            ->assertSee('<span class="font-mono tabular-nums text-[#F3EFEA]">12</span>'."\n".'                        видов', false)
            ->assertDontSee('12 вида');
    }


    public function test_species_page_returns_404_for_unknown_slug(): void
    {
        $this->get(route('species.show', 'unknown-species'))->assertNotFound();
    }
}
