<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpeciesController extends Controller
{
    /**
     * Allowed values for the catalog filters.
     */
    private const DIFFICULTIES = ['easy', 'medium', 'hard'];

    private const ACTIVITIES = ['diurnal', 'nocturnal', 'crepuscular'];

    private const UVB_OPTIONS = ['required', 'not_required'];

    /**
     * Display the filterable species catalog.
     */
    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $species = Species::query()
            ->with(['category', 'careGuide'])
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(
                fn (Builder $inner) => $inner
                    ->where('common_name', 'like', "%{$search}%")
                    ->orWhere('scientific_name', 'like', "%{$search}%")
            ))
            ->when($filters['category'], fn (Builder $query, string $slug) => $query->whereHas(
                'category',
                fn (Builder $category) => $category->where('slug', $slug)
            ))
            ->when($filters['difficulty'], fn (Builder $query, string $difficulty) => $query->where(
                'difficulty_level',
                $difficulty
            ))
            ->when($filters['activity'], fn (Builder $query, string $activity) => $query->where(
                'activity_type',
                $activity
            ))
            ->when($filters['uvb'], fn (Builder $query, string $uvb) => $query->whereHas(
                'careGuide',
                fn (Builder $guide) => $guide->where('uvb_required', $uvb === 'required')
            ))
            ->orderBy('common_name')
            ->paginate(9)
            ->withQueryString();

        return view('species.index', [
            'species' => $species,
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => $filters,
            'favoriteIds' => $this->favoriteIds($request),
        ]);
    }

    /**
     * Display the care card for a single species.
     */
    public function show(Species $species, Request $request): View
    {
        $species->load(['category', 'careGuide', 'equipment']);

        $startBudget = $species->equipment
            ->where('pivot.is_mandatory', true)
            ->sum('approx_price_rub');

        return view('species.show', [
            'species' => $species,
            'startBudget' => $startBudget,
            'favoriteIds' => $this->favoriteIds($request),
        ]);
    }

    /**
     * IDs of the species saved by the current user (empty for guests).
     *
     * @return array<int, int>
     */
    private function favoriteIds(Request $request): array
    {
        return $request->user()?->favorites()->pluck('species.id')->all() ?? [];
    }

    /**
     * Validate the incoming query string and return normalized filter values.
     *
     * @return array{search: string|null, category: string|null, difficulty: string|null, activity: string|null, uvb: string|null}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', Rule::exists('categories', 'slug')],
            'difficulty' => ['nullable', 'string', Rule::in(self::DIFFICULTIES)],
            'activity' => ['nullable', 'string', Rule::in(self::ACTIVITIES)],
            'uvb' => ['nullable', 'string', Rule::in(self::UVB_OPTIONS)],
        ])->validate();

        return [
            'search' => filled($validated['search'] ?? null) ? trim($validated['search']) : null,
            'category' => $validated['category'] ?? null,
            'difficulty' => $validated['difficulty'] ?? null,
            'activity' => $validated['activity'] ?? null,
            'uvb' => $validated['uvb'] ?? null,
        ];
    }
}
