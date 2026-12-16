<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminSpeciesRequest;
use App\Models\Category;
use App\Models\EquipmentItem;
use App\Models\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpeciesController extends Controller
{
    /**
     * Display the paginated species table.
     */
    public function index(): View
    {
        $species = Species::query()
            ->with(['category', 'careGuide'])
            ->withCount(['equipment', 'favoritedBy'])
            ->orderBy('common_name')
            ->paginate(12);

        return view('admin.species.index', [
            'species' => $species,
        ]);
    }

    /**
     * Show the form for creating a new species.
     */
    public function create(): View
    {
        return view('admin.species.form', [
            'species' => new Species,
            'categories' => Category::query()->orderBy('name')->get(),
            'equipment' => EquipmentItem::query()->orderBy('category')->orderBy('name')->get(),
            'attached' => [],
        ]);
    }

    /**
     * Store a newly created species together with its care guide and equipment.
     */
    public function store(AdminSpeciesRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $this->storeImage($request);

        try {
            DB::transaction(function () use ($data, $imagePath): void {
                $species = Species::query()->create(
                    $this->speciesAttributes($data) + [
                        'slug' => $data['slug'] ?: $this->uniqueSlug($data['common_name']),
                        'image_path' => $imagePath,
                    ]
                );

                $species->careGuide()->create($this->careGuideAttributes($data));
                $species->equipment()->sync($this->equipmentPivot($data));
            });
        } catch (\Throwable $exception) {
            $this->deleteImage($imagePath);

            throw $exception;
        }

        return redirect()
            ->route('admin.species.index')
            ->with('status', "Вид «{$data['common_name']}» добавлен в каталог.");
    }

    /**
     * Show the form for editing the given species.
     */
    public function edit(Species $species): View
    {
        $species->load('careGuide', 'equipment');

        return view('admin.species.form', [
            'species' => $species,
            'categories' => Category::query()->orderBy('name')->get(),
            'equipment' => EquipmentItem::query()->orderBy('category')->orderBy('name')->get(),
            'attached' => $species->equipment->keyBy('id')->map(fn (EquipmentItem $item) => [
                'is_mandatory' => (bool) $item->pivot->is_mandatory,
                'comment' => $item->pivot->comment,
            ])->all(),
        ]);
    }

    /**
     * Update the given species together with its care guide and equipment.
     */
    public function update(AdminSpeciesRequest $request, Species $species): RedirectResponse
    {
        $data = $request->validated();
        $oldImage = $species->image_path;
        $newImage = $request->hasFile('image')
            ? $this->storeImage($request)
            : $oldImage;

        try {
            DB::transaction(function () use ($species, $data, $newImage): void {
                $species->update(
                    $this->speciesAttributes($data) + [
                        'slug' => $data['slug'] ?: $this->uniqueSlug($data['common_name'], $species->id),
                        'image_path' => $newImage,
                    ]
                );

                $guide = $species->careGuide;
                if (! array_key_exists('live_food_required', $data) && $guide?->diet_summary === $data['diet_summary']) {
                    $data['live_food_required'] = $guide->live_food_required;
                }

                $species->careGuide()->updateOrCreate([], $this->careGuideAttributes($data));
                $species->equipment()->sync($this->equipmentPivot($data));
            });
        } catch (\Throwable $exception) {
            if ($newImage !== $oldImage) {
                $this->deleteImage($newImage);
            }

            throw $exception;
        }

        if ($oldImage && $oldImage !== $newImage) {
            $this->deleteImage($oldImage);
        }

        return redirect()
            ->route('admin.species.index')
            ->with('status', "Вид «{$species->common_name}» обновлён.");
    }

    /**
     * Delete the species and clean up its care guide, favorites, pivot rows and image.
     */
    public function destroy(Species $species): RedirectResponse
    {
        $name = $species->common_name;
        $image = $species->image_path;

        DB::transaction(function () use ($species): void {
            $species->equipment()->detach();
            $species->favoritedBy()->detach();
            $species->careGuide()->delete();
            $species->delete();
        });

        $this->deleteImage($image);

        return redirect()
            ->route('admin.species.index')
            ->with('status', "Вид «{$name}» удалён.");
    }

    /**
     * Species-level attributes from the validated input.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function speciesAttributes(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'common_name' => $data['common_name'],
            'scientific_name' => $data['scientific_name'],
            'difficulty_level' => $data['difficulty_level'],
            'activity_type' => $data['activity_type'],
            'adult_size_cm' => $data['adult_size_cm'],
            'lifespan_years' => $data['lifespan_years'],
            'description' => $data['description'],
        ];
    }

    /**
     * Care guide attributes from the validated input.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function careGuideAttributes(array $data): array
    {
        return [
            'enclosure_type' => $data['enclosure_type'],
            'min_length_cm' => $data['min_length_cm'],
            'min_width_cm' => $data['min_width_cm'],
            'min_height_cm' => $data['min_height_cm'],
            'temp_warm_min' => $data['temp_warm_min'],
            'temp_warm_max' => $data['temp_warm_max'],
            'temp_cool_min' => $data['temp_cool_min'],
            'temp_cool_max' => $data['temp_cool_max'],
            'humidity_min' => $data['humidity_min'],
            'humidity_max' => $data['humidity_max'],
            'uvb_required' => (bool) ($data['uvb_required'] ?? false),
            'uvb_rating' => ($data['uvb_required'] ?? false) ? ($data['uvb_rating'] ?? null) : null,
            'diet_summary' => $data['diet_summary'],
            'live_food_required' => $data['live_food_required'] ?? null,
            'substrate_notes' => $data['substrate_notes'] ?? null,
        ];
    }

    /**
     * Pivot payload for $species->equipment()->sync().
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{is_mandatory: bool, comment: string|null}>
     */
    private function equipmentPivot(array $data): array
    {
        return collect($data['equipment'] ?? [])
            ->mapWithKeys(fn (array $item) => [
                (int) $item['id'] => [
                    'is_mandatory' => (bool) ($item['is_mandatory'] ?? false),
                    'comment' => filled($item['comment'] ?? null) ? $item['comment'] : null,
                ],
            ])
            ->all();
    }

    /**
     * Build a slug that is unique among species (optionally ignoring the current record).
     */
    private function uniqueSlug(string $commonName, ?int $ignoreId = null): string
    {
        $base = Str::slug($commonName) ?: 'species';
        $slug = $base;
        $suffix = 2;

        while (
            Species::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query, int $id) => $query->whereKeyNot($id))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Persist the uploaded cover under storage/app/public/species.
     */
    private function storeImage(AdminSpeciesRequest $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('species', 'public');
    }

    /**
     * Remove a cover from the public disk.
     */
    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
