<?php

namespace App\Http\Controllers;

use App\Http\Requests\WizardAnswersRequest;
use App\Services\PetMatchmaker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WizardController extends Controller
{
    public function __construct(private readonly PetMatchmaker $matchmaker) {}

    /**
     * Show the step-by-step wizard.
     */
    public function index(Request $request): View
    {
        $answers = session('wizard_answers');
        $results = $answers
            ? $this->matchmaker->rank($answers)
            : collect();

        return view('wizard.index', [
            'steps' => $this->steps(),
            'answers' => $answers,
            'results' => $results,
        ]);
    }

    /**
     * Score all species against the answers.
     *
     * Returns JSON for the Alpine front-end, or falls back to a redirect
     * with results rendered server-side for non-JS clients.
     */
    public function calculate(WizardAnswersRequest $request): JsonResponse|RedirectResponse
    {
        $answers = $request->answers();
        $results = $this->matchmaker->rank($answers);

        $payload = $results
            ->map(fn (array $row) => [
                'id' => $row['species']->id,
                'common_name' => $row['species']->common_name,
                'scientific_name' => $row['species']->scientific_name,
                'slug' => $row['species']->slug,
                'url' => route('species.show', $row['species']),
                'toggle_url' => auth()->check() ? route('favorites.toggle', $row['species']) : route('login'),
                'category' => $row['species']->category?->name,
                'difficulty' => $row['species']->difficulty_level,
                'difficulty_label' => __('species.difficulty.'.$row['species']->difficulty_level),
                'activity' => $row['species']->activity_type,
                'activity_label' => __('species.activity.'.$row['species']->activity_type),
                'adult_size_cm' => $row['species']->adult_size_cm,
                'lifespan_years' => $row['species']->lifespan_years,
                'image_path' => $row['species']->image_path,
                'score' => $row['score'],
                'verdict' => $row['verdict'],
                'pros' => $row['pros'],
                'cons' => $row['cons'],
            ])
            ->values();

        if ($request->expectsJson()) {
            return response()->json([
                'answers' => $answers,
                'results' => $payload,
            ]);
        }

        return redirect()
            ->route('wizard.index')
            ->withInput($answers)
            ->with('wizard_answers', $answers);
    }

    /**
     * Wizard step metadata shared with the view.
     *
     * @return array<int, array<string, mixed>>
     */
    private function steps(): array
    {
        return [
            [
                'key' => 'dimensions',
                'question' => 'Какой террариум поместится у вас дома?',
                'hint' => 'Укажите доступную длину, ширину и высоту в сантиметрах.',
            ],
            [
                'key' => 'food',
                'question' => 'Как вы относитесь к живому корму?',
                'hint' => 'Если вы не готовы кормить питомца живым кормом, выберите первый вариант.',
                'options' => [
                    ['value' => 'no_live', 'label' => 'Только без живого корма', 'description' => 'Подойдёт рацион на основе готовых или замороженных кормов.'],
                    ['value' => 'live_ok', 'label' => 'Готов использовать живой корм', 'description' => 'Например, могу покупать кормовых насекомых.'],
                ],
            ],
            [
                'key' => 'gear',
                'question' => 'Сколько сил готовы вложить в оборудование?',
                'hint' => 'УФ-лампы и термостаты — самая требовательная часть содержания.',
                'options' => [
                    ['value' => 'minimal', 'label' => 'Минимум проводов и ламп', 'description' => 'Хочу вид без строгих требований к УФ-индексу.'],
                    ['value' => 'full', 'label' => 'Готов на полный комплект', 'description' => 'Термоковрик, УФ, термостат — всё по инструкции.'],
                ],
            ],
            [
                'key' => 'time',
                'question' => 'Когда вы чаще всего дома?',
                'hint' => 'Как часто вы сможете наблюдать питомца.',
                'options' => [
                    ['value' => 'day', 'label' => 'Днём', 'description' => 'Хочу наблюдать активность в светлое время.'],
                    ['value' => 'evening', 'label' => 'Вечером и ночью', 'description' => 'Прихожу поздно — интересны ночные и сумеречные виды.'],
                    ['value' => 'any', 'label' => 'Не имеет значения', 'description' => 'Ориентация по времени не важна.'],
                ],
            ],
        ];
    }
}
