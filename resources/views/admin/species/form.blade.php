@extends('layouts.admin')

@php
    $isEdit = $species->exists;
    $guide = $species->careGuide;

    $value = fn (string $key, $default = null) => old($key, data_get($species, $key) ?? ($guide ? data_get($guide, $key) : $default));

    $difficulties = __('species.difficulty');
    $liveFoodRequired = $value('live_food_required');
    $activities = __('species.activity');
    $enclosureTypes = __('species.enclosure');
    $equipmentCategories = __('species.equipment');

    $inputClass = 'mt-1.5 block w-full rounded-lg border border-emerald-900/50 bg-[#0B130E] px-3 py-2 text-sm text-[#F3EFEA] placeholder:text-[#8EA89D]/50 transition-colors focus:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-amber-500/20';
    $selectClass = $inputClass.' select-canopy';
    $checkboxClass = 'size-4 shrink-0 cursor-pointer rounded-lg border border-emerald-700/50 bg-[#0B130E] accent-emerald-600';
    $errorAttr = fn (string $name) => $errors->has($name) ? 'border-rose-700 focus:border-rose-600 focus:ring-rose-500/20' : '';
    $panelClass = 'relative overflow-hidden rounded-2xl border border-emerald-500/15 bg-[#111D16]/80 shadow-2xl shadow-emerald-950/40 backdrop-blur-md before:absolute before:inset-x-0 before:top-0 before:h-[1px] before:bg-gradient-to-r before:from-transparent before:via-emerald-400/20 before:to-transparent';

    // Оборудование: превращаем old() / pivot в карту id => [checked, mandatory, comment]
    $oldEquipment = old('equipment');
    $equipmentState = [];
    foreach ($equipment as $item) {
        $row = is_array($oldEquipment)
            ? (collect($oldEquipment)->firstWhere('id', (string) $item->id) ?? collect($oldEquipment)->firstWhere('id', $item->id))
            : null;

        $equipmentState[$item->id] = [
            'checked' => is_array($oldEquipment) ? $row !== null : isset($attached[$item->id]),
            'is_mandatory' => is_array($oldEquipment)
                ? filter_var($row['is_mandatory'] ?? false, FILTER_VALIDATE_BOOLEAN)
                : (bool) ($attached[$item->id]['is_mandatory'] ?? false),
            'comment' => is_array($oldEquipment)
                ? ($row['comment'] ?? '')
                : ($attached[$item->id]['comment'] ?? ''),
        ];
    }
@endphp

@section('title', $isEdit ? 'Редактирование вида' : 'Новый вид')

@section('content')
    <nav aria-label="Хлебные крошки" class="text-sm text-[#8EA89D]">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('admin.species.index') }}" class="transition-colors hover:text-[#F5F2EB]">Виды</a></li>
            <li aria-hidden="true" class="text-emerald-900">/</li>
            <li aria-current="page" class="font-medium text-[#F3EFEA]">{{ $isEdit ? $species->common_name : 'Новый вид' }}</li>
        </ol>
    </nav>

    <div class="mt-4 flex flex-col gap-2 border-b border-emerald-900/30 pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-serif text-3xl leading-tight text-[#F5F2EB]">
                {{ $isEdit ? 'Редактирование вида' : 'Новый вид' }}
            </h1>
            <p class="mt-1 text-sm text-[#A2B3A8]">
                @if ($isEdit)
                    <span class="font-mono text-xs text-[#8EA89D]">{{ $species->slug }}</span> · обновлено {{ $species->updated_at?->translatedFormat('d.m.Y H:i') }}
                @else
                    Заполните параметры микроклимата и отметьте оборудование чек-листа.
                @endif
            </p>
        </div>

        <a href="{{ route('admin.species.index') }}" class="text-sm font-medium text-[#8EA89D] transition-colors hover:text-[#F5F2EB]">
            ← Назад к списку
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-6 rounded-lg border border-rose-800/40 bg-rose-950/60 px-4 py-3 text-sm text-rose-300">
            <p class="font-medium">Форма содержит ошибки: {{ $errors->count() }}. Проверьте поля ниже.</p>
        </div>
    @endif

    <form method="POST"
          action="{{ $isEdit ? route('admin.species.update', $species) : route('admin.species.store') }}"
          enctype="multipart/form-data"
          class="mt-6 space-y-8"
          novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- 1. Основное --}}
        <section class="{{ $panelClass }}" aria-labelledby="section-main">
            <header class="relative border-b border-emerald-900/30 px-5 py-3">
                <h2 id="section-main" class="font-serif text-base text-[#F5F2EB]">1. Основное</h2>
                <p class="text-xs text-[#8EA89D]">Название, категория и краткое описание вида.</p>
            </header>

            <div class="relative grid grid-cols-1 gap-5 px-5 py-5 sm:grid-cols-2">
                <x-admin.field name="common_name" label="Русское название" required>
                    <input type="text" name="common_name" id="field-common_name" value="{{ $value('common_name') }}" required
                           class="{{ $inputClass }} {{ $errorAttr('common_name') }}">
                </x-admin.field>

                <x-admin.field name="scientific_name" label="Научное название" required>
                    <input type="text" name="scientific_name" id="field-scientific_name" value="{{ $value('scientific_name') }}" required
                           class="{{ $inputClass }} {{ $errorAttr('scientific_name') }}">
                </x-admin.field>

                <x-admin.field name="slug" label="Слаг" hint="Пусто — сгенерируется из названия автоматически.">
                    <input type="text" name="slug" id="field-slug" value="{{ $value('slug') }}" placeholder="leopard-gecko"
                           class="{{ $inputClass }} font-mono {{ $errorAttr('slug') }}">
                </x-admin.field>

                <x-admin.field name="category_id" label="Категория" required>
                    <select name="category_id" id="field-category_id" required class="{{ $selectClass }} {{ $errorAttr('category_id') }}">
                        <option value="" disabled @selected(blank($value('category_id')))>Выберите категорию</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) $value('category_id') === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field name="difficulty_level" label="Уровень сложности" required>
                    <select name="difficulty_level" id="field-difficulty_level" required class="{{ $selectClass }} {{ $errorAttr('difficulty_level') }}">
                        @foreach ($difficulties as $key => $label)
                            <option value="{{ $key }}" @selected($value('difficulty_level') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field name="activity_type" label="Тип активности" required>
                    <select name="activity_type" id="field-activity_type" required class="{{ $selectClass }} {{ $errorAttr('activity_type') }}">
                        @foreach ($activities as $key => $label)
                            <option value="{{ $key }}" @selected($value('activity_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field name="adult_size_cm" label="Размер взрослой особи, см" required>
                    <input type="number" name="adult_size_cm" id="field-adult_size_cm" value="{{ $value('adult_size_cm') }}" min="1" max="255" required
                           class="{{ $inputClass }} {{ $errorAttr('adult_size_cm') }}">
                </x-admin.field>

                <x-admin.field name="lifespan_years" label="Продолжительность жизни, лет" required>
                    <input type="number" name="lifespan_years" id="field-lifespan_years" value="{{ $value('lifespan_years') }}" min="1" max="255" required
                           class="{{ $inputClass }} {{ $errorAttr('lifespan_years') }}">
                </x-admin.field>

                <div class="sm:col-span-2">
                    <x-admin.field name="description" label="Описание" required>
                        <textarea name="description" id="field-description" rows="4" required
                                  class="{{ $inputClass }} {{ $errorAttr('description') }}">{{ $value('description') }}</textarea>
                    </x-admin.field>
                </div>

                <x-admin.field name="image" label="Обложка" hint="JPG, PNG или WebP, до 4 МБ." class="sm:col-span-2">
                    <div class="mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-start">
                        <span class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-emerald-900/60 bg-[#0A120D] text-[#8EA89D]/60">
                            @if ($species->image_path)
                                <img src="{{ asset('storage/'.$species->image_path) }}" alt="Текущая обложка" class="size-full object-cover">
                            @else
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="16" rx="2" />
                                    <circle cx="9" cy="10" r="1.5" />
                                    <path d="m4 17 5-4 4 3 3-2 4 3" />
                                </svg>
                            @endif
                        </span>

                        <div class="min-w-0 flex-1">
                            <input type="file" name="image" id="field-image" accept="image/jpeg,image/png,image/webp"
                                   class="block w-full cursor-pointer rounded-lg border border-emerald-900/50 bg-[#0B130E] text-sm text-[#A2B3A8] file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-emerald-900/50 file:bg-emerald-900/40 file:px-3 file:py-2 file:text-sm file:font-medium file:text-emerald-100 hover:file:bg-emerald-800/60 {{ $errorAttr('image') }}">
                            <p class="mt-1 text-xs text-[#8EA89D]">
                                @if ($species->image_path)
                                    Новая загрузка заменит текущий файл.
                                @else
                                    Файл необязателен.
                                @endif
                            </p>
                        </div>
                    </div>
                </x-admin.field>
            </div>
        </section>

        {{-- 2. Параметры микроклимата --}}
        <section class="{{ $panelClass }}" aria-labelledby="section-care">
            <header class="relative border-b border-emerald-900/30 px-5 py-3">
                <h2 id="section-care" class="font-serif text-base text-[#F5F2EB]">2. Параметры микроклимата</h2>
                <p class="text-xs text-[#8EA89D]">Террариум, температура, влажность, УФ, рацион и субстрат.</p>
            </header>

            <div class="relative grid grid-cols-1 gap-5 px-5 py-5 sm:grid-cols-2 lg:grid-cols-4">
                <x-admin.field name="enclosure_type" label="Тип террариума" required class="sm:col-span-2 lg:col-span-4">
                    <select name="enclosure_type" id="field-enclosure_type" required class="{{ $selectClass }} {{ $errorAttr('enclosure_type') }}">
                        @foreach ($enclosureTypes as $key => $label)
                            <option value="{{ $key }}" @selected($value('enclosure_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field name="min_length_cm" label="Длина, см" required>
                    <input type="number" name="min_length_cm" id="field-min_length_cm" value="{{ $value('min_length_cm') }}" min="10" max="500" required
                           class="{{ $inputClass }} {{ $errorAttr('min_length_cm') }}">
                </x-admin.field>

                <x-admin.field name="min_width_cm" label="Ширина, см" required>
                    <input type="number" name="min_width_cm" id="field-min_width_cm" value="{{ $value('min_width_cm') }}" min="10" max="500" required
                           class="{{ $inputClass }} {{ $errorAttr('min_width_cm') }}">
                </x-admin.field>

                <x-admin.field name="min_height_cm" label="Высота, см" required>
                    <input type="number" name="min_height_cm" id="field-min_height_cm" value="{{ $value('min_height_cm') }}" min="10" max="500" required
                           class="{{ $inputClass }} {{ $errorAttr('min_height_cm') }}">
                </x-admin.field>

                <x-admin.field name="temp_warm_min" label="Прогрев, °C от" required>
                    <input type="number" name="temp_warm_min" id="field-temp_warm_min" value="{{ $value('temp_warm_min') }}" min="0" max="60" required
                           class="{{ $inputClass }} {{ $errorAttr('temp_warm_min') }}">
                </x-admin.field>

                <x-admin.field name="temp_warm_max" label="Прогрев, °C до" required>
                    <input type="number" name="temp_warm_max" id="field-temp_warm_max" value="{{ $value('temp_warm_max') }}" min="0" max="60" required
                           class="{{ $inputClass }} {{ $errorAttr('temp_warm_max') }}">
                </x-admin.field>

                <x-admin.field name="temp_cool_min" label="Фон/ночь, °C от" required>
                    <input type="number" name="temp_cool_min" id="field-temp_cool_min" value="{{ $value('temp_cool_min') }}" min="0" max="60" required
                           class="{{ $inputClass }} {{ $errorAttr('temp_cool_min') }}">
                </x-admin.field>

                <x-admin.field name="temp_cool_max" label="Фон/ночь, °C до" required>
                    <input type="number" name="temp_cool_max" id="field-temp_cool_max" value="{{ $value('temp_cool_max') }}" min="0" max="60" required
                           class="{{ $inputClass }} {{ $errorAttr('temp_cool_max') }}">
                </x-admin.field>

                <x-admin.field name="humidity_min" label="Влажность, % от" required>
                    <input type="number" name="humidity_min" id="field-humidity_min" value="{{ $value('humidity_min') }}" min="0" max="100" required
                           class="{{ $inputClass }} {{ $errorAttr('humidity_min') }}">
                </x-admin.field>

                <x-admin.field name="humidity_max" label="Влажность, % до" required>
                    <input type="number" name="humidity_max" id="field-humidity_max" value="{{ $value('humidity_max') }}" min="0" max="100" required
                           class="{{ $inputClass }} {{ $errorAttr('humidity_max') }}">
                </x-admin.field>

                <div class="sm:col-span-2">
                    <x-admin.field name="uvb_rating" label="Спектр UVB" hint="Например: UVB 5.0. Заполняется, только если УФ нужен.">
                        <input type="text" name="uvb_rating" id="field-uvb_rating" value="{{ $value('uvb_rating') }}" placeholder="UVB 5.0"
                               class="{{ $inputClass }} {{ $errorAttr('uvb_rating') }}">
                    </x-admin.field>
                </div>

                <div class="flex items-end pb-1">
                    <input type="hidden" name="uvb_required" value="0">
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[#A2B3A8]">
                        <input type="checkbox" name="uvb_required" value="1" id="field-uvb_required"
                               @checked((bool) $value('uvb_required'))
                               class="{{ $checkboxClass }}">
                        УФ-лампа обязательна
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:col-span-2 sm:grid-cols-2 lg:col-span-4">
                    <x-admin.field name="diet_summary" label="Рацион" required>
                        <textarea name="diet_summary" id="field-diet_summary" rows="4" required
                                  class="{{ $inputClass }} {{ $errorAttr('diet_summary') }}">{{ $value('diet_summary') }}</textarea>
                    </x-admin.field>
                    <x-admin.field name="live_food_required" label="Нужен ли живой корм?">
                        <select name="live_food_required" id="field-live_food_required"
                                class="{{ $selectClass }} {{ $errorAttr('live_food_required') }}">
                            <option value="" @selected($liveFoodRequired === null || $liveFoodRequired === '')>Не уточнено</option>
                            <option value="1" @selected(in_array($liveFoodRequired, [true, '1'], true))>Да, обязателен</option>
                            <option value="0" @selected(in_array($liveFoodRequired, [false, '0'], true))>Нет, можно обойтись без него</option>
                        </select>
                    </x-admin.field>

                    <x-admin.field name="substrate_notes" label="Субстрат" hint="Необязательно.">
                        <textarea name="substrate_notes" id="field-substrate_notes" rows="4"
                                  class="{{ $inputClass }} {{ $errorAttr('substrate_notes') }}">{{ $value('substrate_notes') }}</textarea>
                    </x-admin.field>
                </div>
            </div>
        </section>

        {{-- 3. Оборудование чек-листа --}}
        <section class="{{ $panelClass }}" aria-labelledby="section-equipment"
                 x-data="{ search: '' }">
            <header class="relative flex flex-col gap-2 border-b border-emerald-900/30 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="section-equipment" class="font-serif text-base text-[#F5F2EB]">3. Оборудование чек-листа</h2>
                    <p class="text-xs text-[#8EA89D]">Отметьте позиции для вида; «обязательно» попадёт в стартовую смету.</p>
                </div>

                <div class="w-full sm:w-64">
                    <label for="equipment-search" class="sr-only">Поиск оборудования</label>
                    <input type="search" id="equipment-search" x-model="search" placeholder="Поиск по названию"
                           class="block w-full rounded-lg border border-emerald-900/50 bg-[#0B130E] px-3 py-1.5 text-sm text-[#F3EFEA] placeholder:text-[#8EA89D]/50 transition-colors focus:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                </div>
            </header>

            @error('equipment')
                <p class="relative border-b border-rose-800/30 bg-rose-950/40 px-5 py-2 text-xs text-rose-300">{{ $message }}</p>
            @enderror

            <ul class="relative divide-y divide-emerald-900/25">
                @forelse ($equipment as $item)
                    @php $state = $equipmentState[$item->id]; @endphp

                    <li x-data="{ checked: @js($state['checked']), mandatory: @js($state['is_mandatory']), name: @js(mb_strtolower($item->name)) }"
                        x-show="search === '' || name.includes(search.toLowerCase())"                        class="grid grid-cols-1 gap-3 px-5 py-4 transition-colors hover:bg-emerald-900/15 sm:grid-cols-12 sm:items-start">
                        <div class="flex items-start gap-3 sm:col-span-5">
                            <input type="checkbox" id="equipment-{{ $item->id }}"
                                   x-model="checked"
                                   class="mt-1 {{ $checkboxClass }}">
                            <input type="hidden" name="equipment[{{ $item->id }}][id]" value="{{ $item->id }}" :disabled="! checked">

                            <label for="equipment-{{ $item->id }}" class="min-w-0 cursor-pointer">
                                <span class="block text-sm font-medium text-[#F3EFEA]">{{ $item->name }}</span>
                                <span class="block text-xs text-[#8EA89D]">
                                    {{ $equipmentCategories[$item->category] ?? $item->category }}
                                    @if ($item->approx_price_rub !== null)
                                        · {{ number_format($item->approx_price_rub, 0, ',', ' ') }} ₽
                                    @endif
                                </span>
                            </label>
                        </div>

                        <div class="pl-7 sm:col-span-2 sm:pl-0">
                            <label class="flex cursor-pointer items-center gap-2 text-xs text-[#A2B3A8]">
                                <input type="checkbox" name="equipment[{{ $item->id }}][is_mandatory]" value="1"
                                       x-model="mandatory" :disabled="! checked"
                                       class="{{ $checkboxClass }}">
                                Обязательно
                            </label>
                        </div>

                        <div class="pl-7 sm:col-span-5 sm:pl-0">
                            <label for="equipment-comment-{{ $item->id }}" class="sr-only">Комментарий к «{{ $item->name }}»</label>
                            <input type="text" id="equipment-comment-{{ $item->id }}" name="equipment[{{ $item->id }}][comment]"
                                   value="{{ $state['comment'] }}" placeholder="Комментарий для чек-листа" maxlength="255"
                                   :disabled="! checked"
                                   class="block w-full rounded-lg border border-emerald-900/50 bg-[#0B130E] px-3 py-1.5 text-sm text-[#F3EFEA] placeholder:text-[#8EA89D]/50 transition-colors focus:border-amber-500/50 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                            @error("equipment.{$item->id}.comment")
                                <p class="mt-1 text-xs text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-[#A2B3A8]">В справочнике пока нет оборудования.</li>
                @endforelse
            </ul>
        </section>

        <div class="flex flex-col-reverse gap-3 border-t border-emerald-900/30 pt-6 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ route('admin.species.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-emerald-500/20 bg-[#0D1610] px-4 py-2.5 text-sm font-medium text-[#A2B3A8] transition-colors hover:border-emerald-400/30 hover:text-[#F5F2EB]">
                Отмена
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg border border-amber-500/40 bg-amber-600 px-5 py-2.5 text-sm font-medium text-stone-950 transition-colors hover:bg-amber-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#09110C]">
                {{ $isEdit ? 'Сохранить изменения' : 'Создать вид' }}
            </button>
        </div>
    </form>
@endsection
