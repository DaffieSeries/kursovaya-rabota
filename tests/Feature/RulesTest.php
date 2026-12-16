<?php

namespace Tests\Feature;

use Database\Seeders\ReptileGuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReptileGuideSeeder::class);
    }

    public function test_rules_page_renders_the_keeper_codex(): void
    {
        $this->get(route('rules.index'))
            ->assertOk()
            ->assertSee('Кодекс ответственного кипера')
            ->assertSee('Фундаментальные правила террариумистики, которые спасают жизни питомцев.')
            ->assertSee('Правило №1')
            ->assertSee('Сначала дом — потом жилец')
            ->assertSee('Правило №6')
            ->assertSee('Карантин и адаптация')
            ->assertSee('Готовы выбрать первого питомца?')
            ->assertSee('href="'.route('wizard.index').'"', false);
    }

    public function test_rules_link_is_available_in_navigation(): void
    {
        $this->get(route('species.index'))
            ->assertOk()
            ->assertSee('Кодекс кипера')
            ->assertSee('href="'.route('rules.index').'"', false);
    }

    public function test_species_page_links_back_to_the_codex(): void
    {
        $this->get(route('species.show', 'leopard-gecko'))
            ->assertOk()
            ->assertSee('href="'.route('rules.index').'"', false);
    }
}
