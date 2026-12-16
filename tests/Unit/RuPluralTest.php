<?php

namespace Tests\Unit;

use App\Support\RuPlural;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RuPluralTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function yearsProvider(): array
    {
        return [
            '1 → год' => [1, 'год'],
            '2 → года' => [2, 'года'],
            '3 → года' => [3, 'года'],
            '4 → года' => [4, 'года'],
            '5 → лет' => [5, 'лет'],
            '10 → лет' => [10, 'лет'],
            '11 → лет (исключение)' => [11, 'лет'],
            '12 → лет (исключение)' => [12, 'лет'],
            '13 → лет (исключение)' => [13, 'лет'],
            '14 → лет (исключение)' => [14, 'лет'],
            '15 → лет' => [15, 'лет'],
            '20 → лет' => [20, 'лет'],
            '21 → год' => [21, 'год'],
            '22 → года' => [22, 'года'],
            '24 → года' => [24, 'года'],
            '25 → лет' => [25, 'лет'],
            '101 → год' => [101, 'год'],
            '111 → лет (исключение)' => [111, 'лет'],
            '114 → лет (исключение)' => [114, 'лет'],
            '121 → год' => [121, 'год'],
            '0 → лет' => [0, 'лет'],
        ];
    }

    #[DataProvider('yearsProvider')]
    public function test_years_are_pluralized(int $count, string $expected): void
    {
        $this->assertSame($expected, RuPlural::form($count, 'год', 'года', 'лет'));
    }

    public function test_species_forms(): void
    {
        $this->assertSame('вид', RuPlural::form(1, 'вид', 'вида', 'видов'));
        $this->assertSame('вида', RuPlural::form(3, 'вид', 'вида', 'видов'));
        $this->assertSame('видов', RuPlural::form(12, 'вид', 'вида', 'видов'));
        $this->assertSame('видов', RuPlural::form(25, 'вид', 'вида', 'видов'));
    }

    public function test_format_prepends_number(): void
    {
        $this->assertSame('10 лет', RuPlural::format(10, ['год', 'года', 'лет']));
        $this->assertSame('1 год', RuPlural::format(1, ['год', 'года', 'лет']));
    }
}
