<?php

namespace App\Support;

final class RuPlural
{
    /**
     * Возвращает правильную форму слова по русским правилам склонения.
     *
     * Число 11–14 (а также 111–114, 211–214...) всегда берёт форму "many"
     * («11 лет», «12 видов»), несмотря на последнюю цифру.
     *
     * @param  array{0: string, 1: string, 2: string}  $forms  [one, few, many]
     *         — например ['год', 'года', 'лет'] или ['вид', 'вида', 'видов'].
     */
    public static function form(int|float $count, string $one, string $few, string $many): string
    {
        $number = abs((int) $count) % 100;
        $lastDigit = $number % 10;

        if ($number >= 11 && $number <= 14) {
            return $many;
        }

        return match ($lastDigit) {
            1 => $one,
            2, 3, 4 => $few,
            default => $many,
        };
    }

    /**
     * Склоняет слово и подставляет его к числу: «1 год», «2 года», «11 лет».
     *
     * @param  array{0: string, 1: string, 2: string}  $forms
     */
    public static function format(int|float $count, array $forms): string
    {
        return $count.' '.self::form($count, ...$forms);
    }
}
