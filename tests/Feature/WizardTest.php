<?php

namespace Tests\Feature;

use App\Models\Species;
use Database\Seeders\ReptileGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WizardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReptileGuideSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<int, array<string, mixed>>
     */
    private function results(array $answers): array
    {
        return $this->postJson(route('wizard.calculate'), $answers)
            ->assertOk()
            ->json('results');
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     * @return array<int, string>
     */
    private function slugs(array $results): array
    {
        return array_column($results, 'slug');
    }

    public function test_wizard_page_is_public(): void
    {
        $this->get(route('wizard.index'))
            ->assertOk()
            ->assertSee('Подберите питомца под свои условия')
            ->assertSee('answers.dimensions.length')
            ->assertSee('answers.dimensions.width')
            ->assertSee('answers.dimensions.height')
            ->assertSee('Мастер подбора');
    }

    public function test_no_live_food_rejects_species_that_require_it_even_if_they_eat_puree(): void
    {
        $results = $this->results([
            'space' => 'large',
            'food' => 'no_live',
            'gear' => 'full',
            'time' => 'any',
        ]);

        $this->assertNotEmpty($results);

        $crested = collect($results)->firstWhere('slug', 'crested-gecko');
        $this->assertNotNull($crested, 'Крестед питается пюре и должен попасть в подборку.');
        $this->assertContains('crested-gecko', $this->slugs($results));

        $gecko = collect($results)->firstWhere('slug', 'madagascar-day-gecko');
        $this->assertSame(0, $gecko['score']);
        $this->assertSame('Не подходит', $gecko['verdict']);
        $this->assertContains('Для этого вида нужен живой корм.', $gecko['cons']);
        $this->assertGreaterThan($gecko['score'], $crested['score']);
    }

    public function test_unknown_live_food_requirement_is_not_recommended_when_live_food_is_unavailable(): void
    {
        Species::query()->where('slug', 'crested-gecko')->firstOrFail()
            ->careGuide()->update(['live_food_required' => null]);

        $results = $this->results([
            'space' => 'medium',
            'food' => 'no_live',
            'gear' => 'full',
            'time' => 'any',
        ]);

        $crested = collect($results)->firstWhere('slug', 'crested-gecko');
        $this->assertSame(0, $crested['score']);
        $this->assertSame('Недостаточно данных', $crested['verdict']);
    }

    public function test_each_dimension_must_fit_even_if_the_longest_side_is_large_enough(): void
    {
        $results = $this->results([
            'dimensions' => ['length' => 90, 'width' => 40, 'height' => 45],
            'food' => 'live_ok',
            'gear' => 'full',
            'time' => 'any',
        ]);

        $dragon = collect($results)->firstWhere('slug', 'bearded-dragon');
        $this->assertNotNull($dragon);
        $this->assertStringContainsString('Нужен террариум от 90 × 45 × 45 см', implode(' ', $dragon['cons']));
        $this->assertSame('Не подходит', $dragon['verdict']);
        $this->assertSame(0, $dragon['score']);
    }

    public function test_diurnal_time_prefers_day_active_species(): void
    {
        $answers = [
            'dimensions' => ['length' => 120, 'width' => 60, 'height' => 90],
            'food' => 'live_ok',
            'gear' => 'full',
            'time' => 'day',
        ];

        $dayResults = collect($this->results($answers));
        $eveningResults = collect($this->results(array_replace($answers, ['time' => 'evening'])));

        $dragonByDay = $dayResults->firstWhere('slug', 'bearded-dragon');
        $dragonByEvening = $eveningResults->firstWhere('slug', 'bearded-dragon');
        $this->assertGreaterThan($dragonByEvening['score'], $dragonByDay['score']);

        $crestie = $dayResults->firstWhere('slug', 'crested-gecko');
        $this->assertStringContainsString('активен ночью', implode(' ', $crestie['cons']));
    }

    public function test_results_are_sorted_and_scored_between_0_and_100(): void
    {
        $results = $this->results([
            'space' => 'medium',
            'food' => 'no_live',
            'gear' => 'minimal',
            'time' => 'evening',
        ]);

        $scores = array_column($results, 'score');
        $sorted = $scores;
        rsort($sorted);

        $this->assertSame($sorted, $scores);
        $this->assertTrue(max($scores) <= 100 && min($scores) >= 0);
        $this->assertSame('crested-gecko', $results[0]['slug'], 'Для «без насекомых + минимум УФ + вечер» должен выигрывать бананоед.');
    }

    public function test_validation_requires_all_answers(): void
    {
        $this->postJson(route('wizard.calculate'), ['space' => 'small'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['food', 'gear', 'time']);
    }

    public function test_invalid_answer_value_is_rejected(): void
    {
        $this->postJson(route('wizard.calculate'), [
            'space' => 'huge',
            'food' => 'live_ok',
            'gear' => 'full',
            'time' => 'day',
        ])->assertStatus(422)->assertJsonValidationErrors(['space']);
    }

    public function test_partial_or_out_of_range_dimensions_are_rejected_even_with_legacy_space(): void
    {
        $this->postJson(route('wizard.calculate'), [
            'space' => 'large',
            'dimensions' => ['length' => 0, 'width' => 501],
            'food' => 'live_ok',
            'gear' => 'full',
            'time' => 'any',
        ])->assertStatus(422)->assertJsonValidationErrors(['dimensions.length', 'dimensions.width', 'dimensions.height']);
    }

    public function test_non_json_request_redirects_back_with_answers(): void
    {
        $this->from(route('wizard.index'))
            ->post(route('wizard.calculate'), [
                'space' => 'medium',
                'food' => 'no_live',
                'gear' => 'minimal',
                'time' => 'evening',
            ])
            ->assertRedirect(route('wizard.index'))
            ->assertSessionHas('wizard_answers');
    }
}
