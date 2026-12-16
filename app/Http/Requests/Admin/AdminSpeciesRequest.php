<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSpeciesRequest extends FormRequest
{
    /**
     * Route access is already guarded by the admin middleware.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Validation rules for creating and updating a species together with its care guide.
     *
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        $speciesId = $this->route('species')?->id;

        return [
            // 1. Основное
            'common_name' => ['required', 'string', 'max:150'],
            'scientific_name' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('species', 'slug')->ignore($speciesId),
            ],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'difficulty_level' => ['required', 'string', Rule::in(['easy', 'medium', 'hard'])],
            'activity_type' => ['required', 'string', Rule::in(['diurnal', 'nocturnal', 'crepuscular'])],
            'adult_size_cm' => ['required', 'integer', 'min:1', 'max:255'],
            'lifespan_years' => ['required', 'integer', 'min:1', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],

            // 2. Параметры микроклимата
            'enclosure_type' => ['required', 'string', Rule::in(['horizontal', 'vertical', 'cube', 'aquaterrarium'])],
            'min_length_cm' => ['required', 'integer', 'min:10', 'max:500'],
            'min_width_cm' => ['required', 'integer', 'min:10', 'max:500'],
            'min_height_cm' => ['required', 'integer', 'min:10', 'max:500'],
            'temp_warm_min' => ['required', 'integer', 'min:0', 'max:60'],
            'temp_warm_max' => ['required', 'integer', 'min:0', 'max:60', 'gte:temp_warm_min'],
            'temp_cool_min' => ['required', 'integer', 'min:0', 'max:60', 'lte:temp_warm_min'],
            'temp_cool_max' => ['required', 'integer', 'min:0', 'max:60', 'gte:temp_cool_min', 'lte:temp_warm_max'],
            'humidity_min' => ['required', 'integer', 'min:0', 'max:100'],
            'humidity_max' => ['required', 'integer', 'min:0', 'max:100', 'gte:humidity_min'],
            'uvb_required' => ['nullable', 'boolean'],
            'uvb_rating' => ['nullable', 'string', 'max:50'],
            'diet_summary' => ['required', 'string', 'max:5000'],
            'live_food_required' => ['nullable', 'boolean'],
            'substrate_notes' => ['nullable', 'string', 'max:5000'],

            // 3. Оборудование чек-листа
            'equipment' => ['nullable', 'array'],
            'equipment.*.id' => ['required', 'integer', Rule::exists('equipment_items', 'id')],
            'equipment.*.is_mandatory' => ['nullable', 'boolean'],
            'equipment.*.comment' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Human readable attribute names for the error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'common_name' => 'русское название',
            'scientific_name' => 'научное название',
            'slug' => 'слаг',
            'category_id' => 'категория',
            'difficulty_level' => 'уровень сложности',
            'activity_type' => 'тип активности',
            'adult_size_cm' => 'размер взрослой особи',
            'lifespan_years' => 'продолжительность жизни',
            'description' => 'описание',
            'image' => 'обложка',
            'enclosure_type' => 'тип террариума',
            'min_length_cm' => 'длина террариума',
            'min_width_cm' => 'ширина террариума',
            'min_height_cm' => 'высота террариума',
            'temp_warm_min' => 'минимальная температура прогрева',
            'temp_warm_max' => 'максимальная температура прогрева',
            'temp_cool_min' => 'минимальная фоновая температура',
            'temp_cool_max' => 'максимальная фоновая температура',
            'humidity_min' => 'минимальная влажность',
            'humidity_max' => 'максимальная влажность',
            'uvb_rating' => 'спектр UVB',
            'diet_summary' => 'рацион',
            'live_food_required' => 'необходимость живого корма',
            'substrate_notes' => 'субстрат',
            'equipment.*.id' => 'оборудование',
            'equipment.*.comment' => 'комментарий к оборудованию',
        ];
    }

    /**
     * Normalise checkbox input before validation so unchecked boxes become false.
     */
    protected function prepareForValidation(): void
    {
        $equipment = collect($this->input('equipment', []))
            ->map(fn ($item) => [
                'id' => (int) ($item['id'] ?? 0),
                'is_mandatory' => filter_var($item['is_mandatory'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'comment' => filled($item['comment'] ?? null) ? trim((string) $item['comment']) : null,
            ])
            ->all();

        $this->merge([
            'slug' => filled($this->input('slug')) ? str($this->input('slug'))->slug()->toString() : null,
            'uvb_required' => $this->boolean('uvb_required'),
            'equipment' => $equipment,
        ]);
    }
}
