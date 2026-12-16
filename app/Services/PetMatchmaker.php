<?php

namespace App\Services;

use App\Models\Species;
use Illuminate\Support\Collection;

class PetMatchmaker
{
    public const LEGACY_SPACE_LIMITS = [
        'small' => 40,
        'medium' => 60,
        'large' => 70,
    ];

    public const FOOD = ['no_live', 'live_ok'];

    public const GEAR = ['minimal', 'full'];

    public const TIME = ['day', 'evening', 'any'];

    /**
     * Score every species against the user's answers.
     *
     * @param  array{space?: string, dimensions?: array{length: int|numeric-string, width: int|numeric-string, height: int|numeric-string}, food: string, gear: string, time: string}  $answers
     * @return Collection<int, array{species: Species, score: int, verdict: string, pros: array<int, string>, cons: array<int, string>}>
     */
    public function rank(array $answers): Collection
    {
        return Species::query()
            ->with(['category', 'careGuide'])
            ->get()
            ->map(fn (Species $species) => $this->evaluate($species, $answers))
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Evaluate one species and produce a score with explanations.
     *
     * @param  array{space?: string, dimensions?: array{length: int|numeric-string, width: int|numeric-string, height: int|numeric-string}, food: string, gear: string, time: string}  $answers
     * @return array{species: Species, score: int, verdict: string, pros: array<int, string>, cons: array<int, string>}
     */
    public function evaluate(Species $species, array $answers): array
    {
        $guide = $species->careGuide;

        if (! $guide) {
            return [
                'species' => $species,
                'score' => 0,
                'verdict' => 'Недостаточно данных',
                'pros' => [],
                'cons' => ['У вида ещё не заполнена карточка ухода.'],
            ];
        }

        $pros = [];
        $cons = [];
        $score = 0;

        $legacyLimit = self::LEGACY_SPACE_LIMITS[$answers['space'] ?? ''] ?? 0;
        $available = $answers['dimensions'] ?? ['length' => $legacyLimit, 'width' => $legacyLimit, 'height' => $legacyLimit];
        $fits = $guide->min_length_cm <= $available['length']
            && $guide->min_width_cm <= $available['width']
            && $guide->min_height_cm <= $available['height'];
        $requiredSize = "{$guide->min_length_cm} × {$guide->min_width_cm} × {$guide->min_height_cm} см";

        if ($fits) {
            $score += 30;
            $pros[] = "Хватает места для террариума размером {$requiredSize}.";
        } else {
            $cons[] = "Нужен террариум от {$requiredSize} (длина × ширина × высота).";
        }

        $avoidsLiveFood = $answers['food'] === 'no_live';
        $liveFoodRequired = $guide->live_food_required;

        if ($liveFoodRequired === null) {
            $cons[] = 'В карточке ухода не уточнено, обязателен ли живой корм.';
        } elseif ($avoidsLiveFood && $liveFoodRequired) {
            $cons[] = 'Для этого вида нужен живой корм.';
        } else {
            $score += 30;
            $pros[] = $liveFoodRequired
                ? 'Вы готовы к кормлению живым кормом.'
                : 'Для этого вида есть рацион без живого корма.';
        }

        if (! $fits || ($avoidsLiveFood && $liveFoodRequired !== false)) {
            return [
                'species' => $species,
                'score' => 0,
                'verdict' => $fits && $liveFoodRequired === null ? 'Недостаточно данных' : 'Не подходит',
                'pros' => [],
                'cons' => $cons,
            ];
        }

        // --- 3. Оборудование и свет (20 баллов) -----------------------------------
        $gear = $answers['gear'] ?? 'full';
        $largestSide = max($guide->min_length_cm, $guide->min_width_cm, $guide->min_height_cm);
        $heavyGear = (bool) $guide->uvb_required || $largestSide >= 90;

        if ($gear === 'full') {
            $score += 20;
            $pros[] = $guide->uvb_required
                ? 'Полный комплект с УФ полностью закрывает потребности вида.'
                : 'Сложное оборудование не обязательно, но комплект не помешает.';
        } elseif (! $heavyGear) {
            $score += 20;
            $pros[] = 'Не требует сильного УФ и сложной автоматики.';
        } else {
            $score += 5;
            $cons[] = $guide->uvb_required
                ? 'Нужна УФ-лампа — без неё содержать вид нельзя.'
                : 'Требует таймеров/термостата и более сложной настройки.';
        }

        // --- 4. Активность (20 баллов) --------------------------------------------
        $time = $answers['time'] ?? 'any';

        $activityMatches = match (true) {
            $time === 'any' => true,
            $time === 'day' => $species->activity_type === 'diurnal',
            $time === 'evening' => in_array($species->activity_type, ['nocturnal', 'crepuscular'], true),
            default => false,
        };

        if ($activityMatches) {
            $score += 20;
            $pros[] = match ($species->activity_type) {
                'diurnal' => 'Активен днём — удобно наблюдать.',
                'nocturnal' => 'Активен ночью — совпадает с вашим графиком.',
                'crepuscular' => 'Активен в сумерках — подходит для вечерних наблюдений.',
                default => 'Подходит по режиму активности.',
            };
        } else {
            $label = match ($species->activity_type) {
                'diurnal' => 'активен днём',
                'nocturnal' => 'активен ночью',
                'crepuscular' => 'активен в сумерках',
                default => 'активность не уточнена',
            };
            $cons[] = 'Активность не совпадает с выбранным временем — '.$label.'.';
        }

        // --- Бонусы ---------------------------------------------------------------
        $difficultyBonus = match ($species->difficulty_level) {
            'easy' => 10,
            'medium' => 5,
            default => 0,
        };
        $score += $difficultyBonus;
        $pros[] = match ($species->difficulty_level) {
            'easy' => 'Уровень сложности: лёгкий — подходит новичку.',
            'medium' => 'Уровень сложности: средний — понадобится внимание к параметрам.',
            default => 'Уровень сложности: сложный.',
        };

        $score = max(0, min(100, $score));

        return [
            'species' => $species,
            'score' => $score,
            'verdict' => $this->verdict($score),
            'pros' => array_values(array_unique($pros)),
            'cons' => array_values(array_unique($cons)),
        ];
    }

    /**
     * Verdict label for a score.
     */
    private function verdict(int $score): string
    {
        return match (true) {
            $score >= 85 => 'Высокое соответствие',
            $score >= 65 => 'Хорошее совпадение',
            $score >= 45 => 'Компромиссное совпадение',
            default => 'Не подходит',
        };
    }
}
