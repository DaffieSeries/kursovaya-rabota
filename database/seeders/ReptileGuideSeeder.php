<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\EquipmentItem;
use App\Models\Species;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReptileGuideSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * The seeder is idempotent: every lookup uses a unique natural key
     * (slug for categories/species, name for equipment, email for users),
     * so `php artisan db:seed` can be run repeatedly.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $equipment = $this->seedEquipment();
            $categories = $this->seedCategories();

            $slugToId = [];

            foreach ($this->speciesDefinitions($categories, $equipment) as $definition) {
                $slugToId[$definition['slug']] = $this->seedSpecies($definition)->id;
            }

            $this->seedFavorites(array_values($slugToId));
        });
    }

    /**
     * Seed the equipment pool keyed by a stable name.
     *
     * @return array<string, EquipmentItem>
     */
    private function seedEquipment(): array
    {
        $items = [
            'thermo_mat' => [
                'name' => 'Термоковрик 7W с регулятором',
                'category' => 'heating',
                'approx_price_rub' => 1500,
                'description' => 'Мягкий коврик с терморегулятором для локального прогрева дна.',
            ],
            'shelf_liner' => [
                'name' => 'Коврик-подстилка для террариума',
                'category' => 'substrate',
                'approx_price_rub' => 400,
                'description' => 'Легко моющаяся подстилка, безопасна при случайном заглатывании.',
            ],
            'sphagnum' => [
                'name' => 'Мох сфагнум',
                'category' => 'substrate',
                'approx_price_rub' => 500,
                'description' => 'Удерживает влагу, используется во влажных камерах и укрытиях.',
            ],
            'humid_hide' => [
                'name' => 'Влажная камера',
                'category' => 'decor_hides',
                'approx_price_rub' => 700,
                'description' => 'Закрытое укрытие с влажным субстратом для линьки.',
            ],
            'calcium_d3' => [
                'name' => 'Кальций с витамином D3',
                'category' => 'supplement',
                'approx_price_rub' => 600,
                'description' => 'Порошковая подкормка для обсыпки кормовых насекомых.',
            ],
            'uvb_5' => [
                'name' => 'Лампа UVB 5.0',
                'category' => 'lighting',
                'approx_price_rub' => 2200,
                'description' => 'Компактная UVB-лампа 5.0 для дневных и сумеречных видов.',
            ],
            'thermo_hygro' => [
                'name' => 'Термометр-гигрометр',
                'category' => 'measuring',
                'approx_price_rub' => 900,
                'description' => 'Цифровой прибор для контроля температуры и влажности.',
            ],
            'hygro_analog' => [
                'name' => 'Аналоговый гигрометр',
                'category' => 'measuring',
                'approx_price_rub' => 350,
                'description' => 'Простой гигрометр для непрерывного контроля влажности.',
            ],
            'vivarium_45x45x60' => [
                'name' => 'Вертикальный террариум 45×45×60 см',
                'category' => 'enclosure',
                'approx_price_rub' => 6500,
                'description' => 'Стеклянный террариум с вентиляцией для древесных видов.',
            ],
            'vivarium_60x40x40' => [
                'name' => 'Горизонтальный террариум 60×40×40 см',
                'category' => 'enclosure',
                'approx_price_rub' => 5500,
                'description' => 'Стеклянный террариум для наземных видов.',
            ],
            'pangea' => [
                'name' => 'Пюре Pangea',
                'category' => 'supplement',
                'approx_price_rub' => 1200,
                'description' => 'Полноценное фруктовое пюре для бананоедов, содержит витамины и кальций.',
            ],
            'vivarium_90x45x45' => [
                'name' => 'Горизонтальный террариум 90×45×45 см',
                'category' => 'enclosure',
                'approx_price_rub' => 8900,
                'description' => 'Просторный террариум для крупных наземных видов.',
            ],
            'uvb_10' => [
                'name' => 'Лампа UVB 10.0 (T5)',
                'category' => 'lighting',
                'approx_price_rub' => 3200,
                'description' => 'Сильная UVB-трубка для пустынных дневных видов.',
            ],
            'ceramic_lamp' => [
                'name' => 'Керамическая лампа 60W',
                'category' => 'heating',
                'approx_price_rub' => 1900,
                'description' => 'Греет без света, подходит для дневного прогрева без риска нарушить режим.',
            ],
            'thermostat' => [
                'name' => 'Термостат-регулятор',
                'category' => 'heating',
                'approx_price_rub' => 2600,
                'description' => 'Держит заданную температуру и защищает от перегрева.',
            ],
            'small_vivarium' => [
                'name' => 'Мини-террариум 30×30×45 см',
                'category' => 'enclosure',
                'approx_price_rub' => 4200,
                'description' => 'Компактный вертикальный террариум для карликовых видов.',
            ],
            'spray_bottle' => [
                'name' => 'Пульверизатор 1 л',
                'category' => 'measuring',
                'approx_price_rub' => 450,
                'description' => 'Для ежедневного опрыскивания и поддержания влажности.',
            ],
            'fruit_premix' => [
                'name' => 'Фруктовая смесь с кальцием',
                'category' => 'supplement',
                'approx_price_rub' => 850,
                'description' => 'Сухая смесь для всеядных видов: основа на фруктах и белки насекомых.',
            ],
            'mess_terrarium_60x45x90' => [
                'name' => 'Сетчатый террариум для хамелеона 60×45×90 см',
                'category' => 'enclosure',
                'approx_price_rub' => 9500,
                'description' => 'Полностью сетчатый вертикальный террариум с высокой вентиляцией — основа для хамелеонов.',
            ],
            'aquarium_60x30x35' => [
                'name' => 'Аквариум 60×30×35 см',
                'category' => 'enclosure',
                'approx_price_rub' => 4800,
                'description' => 'Стеклянный аквариум-основа для акватеррариума: вода и островок суши.',
            ],
            'cube_vivarium_30x30x30' => [
                'name' => 'Куб-террариум 30×30×30 см',
                'category' => 'enclosure',
                'approx_price_rub' => 3900,
                'description' => 'Компактный куб для мелких древесных и групповых видов.',
            ],
            'vivarium_80x40x40' => [
                'name' => 'Горизонтальный террариум 80×40×40 см',
                'category' => 'enclosure',
                'approx_price_rub' => 6800,
                'description' => 'Удлинённый горизонтальный объём для некрупных змей.',
            ],
            'aquarium_filter' => [
                'name' => 'Аквариумный фильтр',
                'category' => 'measuring',
                'approx_price_rub' => 2400,
                'description' => 'Внутренний фильтр с аэрацией для воды в акватеррариуме.',
            ],
            'drip_waterer' => [
                'name' => 'Капельная поилка',
                'category' => 'decor_hides',
                'approx_price_rub' => 700,
                'description' => 'Капельница-дриппер: хамелеоны пьют только стекающие капли.',
            ],
        ];

        $models = [];

        foreach ($items as $key => $data) {
            $models[$key] = EquipmentItem::query()->updateOrCreate(
                ['name' => $data['name']],
                $data,
            );
        }

        return $models;
    }

    /**
     * Seed the categories keyed by their slug.
     *
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $definitions = [
            'geckos' => [
                'name' => 'Гекконы',
                'description' => 'Наземные и древесные гекконы — популярные питомцы для начинающих террариумистов.',
            ],
            'tree-frogs' => [
                'name' => 'Древесные лягушки',
                'description' => 'Древесные лягушки и квакши требуют высокой влажности и вертикального террариума.',
            ],
            'agamas' => [
                'name' => 'Агамы и ящерицы',
                'description' => 'Ящерицы с ярко выраженным дневным поведением и высокими требованиями к УФ.',
            ],
            'skinks' => [
                'name' => 'Сцинки',
                'description' => 'Плотные всеядные ящерицы с простым контактом и долгой продолжительностью жизни.',
            ],
            'poison-frogs' => [
                'name' => 'Ядовитые лягушки',
                'description' => 'Яркие тропические лягушки для влажных вертикальных террариумов.',
            ],
            'snakes' => [
                'name' => 'Змеи',
                'description' => 'Неядовитые змеи для террариума: спокойные, понятные и с предсказуемым рационом.',
            ],
            'salamanders-newts' => [
                'name' => 'Саламандры и тритоны',
                'description' => 'Хвостатые амфибии: наземные саламандры и тритоны, часть жизни проводящие в воде.',
            ],
            'chameleons' => [
                'name' => 'Хамелеоны',
                'description' => 'Дневные древесные ящерицы с высокими требованиями к УФ, вентиляции и влажности.',
            ],
        ];

        $models = [];

        foreach ($definitions as $slug => $data) {
            $models[$slug] = Category::query()->updateOrCreate(
                ['slug' => $slug],
                $data + ['slug' => $slug],
            );
        }

        return $models;
    }

    /**
     * All species definitions.
     *
     * @param  array<string, Category>  $categories
     * @param  array<string, EquipmentItem>  $equipment
     * @return array<int, array<string, mixed>>
     */
    private function speciesDefinitions(array $categories, array $equipment): array
    {
        $e = $equipment;

        return [
            [
                'category' => $categories['geckos'],
                'common_name' => 'Пятнистый эублефар',
                'scientific_name' => 'Eublepharis macularius',
                'slug' => 'leopard-gecko',
                'image_path' => 'species/TxsESL6XguvvpWkYrrtXqekt8vAOo6Ogz4WMraTu.jpg',
                'difficulty_level' => 'easy',
                'activity_type' => 'crepuscular',
                'adult_size_cm' => 23,
                'lifespan_years' => 20,
                'description' => 'Спокойный наземный геккон без присосок. Активен преимущественно в сумерках, '
                    .'хорошо приручается и легко размножается в неволе. Отличается от других гекконов подвижными веками.',
                'care_guide' => [
                    'enclosure_type' => 'horizontal',
                    'min_length_cm' => 60,
                    'min_width_cm' => 40,
                    'min_height_cm' => 40,
                    'temp_warm_min' => 30,
                    'temp_warm_max' => 32,
                    'temp_cool_min' => 24,
                    'temp_cool_max' => 26,
                    'humidity_min' => 30,
                    'humidity_max' => 40,
                    'uvb_required' => false,
                    'uvb_rating' => null,
                    'diet_summary' => 'Живые насекомые: сверчки, тараканы, мучной хрущ. 2–3 раза в неделю, '
                        .'обильно обсыпать кальцием с D3, в террариуме всегда должна быть чистая вода.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Мелкий песок фракции 0,1–0,5 мм безопасен для взрослых особей, '
                        .'для молодых особей лучше коврик или бумага.',
                ],
                'equipment' => [
                    [$e['vivarium_60x40x40'], false, 'Рекомендуемый минимальный размер для взрослой особи.'],
                    [$e['thermo_mat'], true, 'Располагать строго под 1/3 площади дна.'],
                    [$e['shelf_liner'], false, 'Простой и безопасный субстрат для молодых особей.'],
                    [$e['humid_hide'], true, 'Незаменим в период линьки.'],
                    [$e['calcium_d3'], true, 'Каждое кормление обсыпать насекомых.'],
                    [$e['thermo_hygro'], true, 'Контроль точки прогрева обязателен.'],
                ],
            ],
            [
                'category' => $categories['geckos'],
                'common_name' => 'Реснитчатый бананоед',
                'scientific_name' => 'Correlophus ciliatus',
                'slug' => 'crested-gecko',
                'image_path' => 'species/AfCJgT9sYp4GN5deNqHgMt98Php7fApV4N3SQHAx.png',
                'difficulty_level' => 'easy',
                'activity_type' => 'nocturnal',
                'adult_size_cm' => 20,
                'lifespan_years' => 20,
                'description' => 'Древесный геккон с характерными ресничками над глазами. Ночной, прыгучий, '
                    .'но неагрессивный. Питается преимущественно фруктовыми пюре, что делает уход простым.',
                'care_guide' => [
                    'enclosure_type' => 'vertical',
                    'min_length_cm' => 45,
                    'min_width_cm' => 45,
                    'min_height_cm' => 60,
                    'temp_warm_min' => 24,
                    'temp_warm_max' => 26,
                    'temp_cool_min' => 20,
                    'temp_cool_max' => 22,
                    'humidity_min' => 60,
                    'humidity_max' => 80,
                    'uvb_required' => false,
                    'uvb_rating' => 'UVB 2.0–5.0 (по желанию)',
                    'diet_summary' => 'Фруктовое пюре Repashy или Pangea как основа рациона, 2–3 раза в неделю. '
                        .'Изредка пыль сверчков в качестве лакомства и обогащения рациона.',
                    'live_food_required' => false,
                    'substrate_notes' => 'Кокосовый субстрат, сфагнум или почвосмесь без удобрений. '
                        .'Не использовать мелкий песок.',
                ],
                'equipment' => [
                    [$e['vivarium_45x45x60'], false, 'Минимальный объём для взрослой пары.'],
                    [$e['pangea'], true, 'Основа рациона.'],
                    [$e['sphagnum'], true, 'Для поддержания влажности и влажной камеры.'],
                    [$e['hygro_analog'], true, 'Обязательный контроль влажности.'],
                    [$e['thermo_hygro'], false, 'Комнатная температура, термоковрик не требуется.'],
                    [$e['calcium_d3'], false, 'Иногда добавлять в пюре при росте молодых особей.'],
                ],
            ],
            [
                'category' => $categories['tree-frogs'],
                'common_name' => 'Красноглазая квакша',
                'scientific_name' => 'Agalychnis callidryas',
                'slug' => 'red-eyed-tree-frog',
                'image_path' => 'species/ljO0whBOxLjPGfZLZ6y7ZacfVaPH60y5MQRDPsVq.jpg',
                'difficulty_level' => 'medium',
                'activity_type' => 'nocturnal',
                'adult_size_cm' => 8,
                'lifespan_years' => 10,
                'description' => 'Яркая древесная квакша с красными глазами и сине-жёлтыми боками. '
                    .'Ночная, чувствительна к параметрам среды, требует высокой влажности и хорошей вентиляции.',
                'care_guide' => [
                    'enclosure_type' => 'vertical',
                    'min_length_cm' => 45,
                    'min_width_cm' => 45,
                    'min_height_cm' => 60,
                    'temp_warm_min' => 26,
                    'temp_warm_max' => 28,
                    'temp_cool_min' => 22,
                    'temp_cool_max' => 24,
                    'humidity_min' => 70,
                    'humidity_max' => 90,
                    'uvb_required' => true,
                    'uvb_rating' => 'UVB 5.0',
                    'diet_summary' => 'Живые сверчки и тараканы подходящего размера 2–3 раза в неделю, '
                        .'обильно обсыпанные кальцием с D3. В террариуме всегда должна быть вода.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Сфагнум, кокосовое волокно или лиственный опад. Корм лучше давать '
                        .'пинцетом, чтобы квакша не заглатывала субстрат.',
                ],
                'equipment' => [
                    [$e['vivarium_45x45x60'], true, 'Вертикальный объём обязателен для древесного вида.'],
                    [$e['uvb_5'], true, 'УФ обязательно для синтеза витамина D3.'],
                    [$e['sphagnum'], true, 'Для поддержания влажности 70–90%.'],
                    [$e['humid_hide'], false, 'Дополнительное укрытие для дневного отдыха.'],
                    [$e['calcium_d3'], true, 'Каждое кормление обсыпать насекомых.'],
                    [$e['thermo_hygro'], true, 'Контроль температуры и влажности критичен.'],
                ],
            ],
            [
                'category' => $categories['agamas'],
                'common_name' => 'Бородатая агама',
                'scientific_name' => 'Pogona vitticeps',
                'slug' => 'bearded-dragon',
                'image_path' => 'species/uk9YMWTRE5lUDflOvTB4kGwMVQh6yZFwniptKjdG.jpg',
                'difficulty_level' => 'medium',
                'activity_type' => 'diurnal',
                'adult_size_cm' => 50,
                'lifespan_years' => 12,
                'description' => 'Крупная пустынная ящерица с узнаваемой «бородой». Контактная, охотно сидит на руках, '
                    .'но требует просторного террариума, сильного УФ и сбалансированной всеядной диеты.',
                'care_guide' => [
                    'enclosure_type' => 'horizontal',
                    'min_length_cm' => 90,
                    'min_width_cm' => 45,
                    'min_height_cm' => 45,
                    'temp_warm_min' => 38,
                    'temp_warm_max' => 42,
                    'temp_cool_min' => 24,
                    'temp_cool_max' => 28,
                    'humidity_min' => 30,
                    'humidity_max' => 50,
                    'uvb_required' => true,
                    'uvb_rating' => 'UVB 10.0',
                    'diet_summary' => 'Всеядная: живые насекомые (сверчки, тараканы) 2–3 раза в неделю летом, '
                        .'салат, тёртая тыква и кабачок. Молодым особям больше белка, взрослым — больше зелени.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Для взрослых — песчано-земляная смесь без удобрений; '
                        .'молодых лучше держать на плитке или бумаге.',
                ],
                'equipment' => [
                    [$e['vivarium_90x45x45'], true, 'Меньше 90 см в длину — стресс и проблемы с обогревом.'],
                    [$e['uvb_10'], true, 'UVB 10.0 обязательна, без неё развивается МБД.'],
                    [$e['ceramic_lamp'], true, 'Основной источник точки прогрева.'],
                    [$e['thermostat'], true, 'Контроль температуры прогрева обязателен.'],
                    [$e['calcium_d3'], true, 'Обсыпать насекомых каждое кормление.'],
                    [$e['thermo_hygro'], true, 'Два термометра: зона прогрева и холодный угол.'],
                ],
            ],
            [
                'category' => $categories['skinks'],
                'common_name' => 'Синеязыкий сцинк',
                'scientific_name' => 'Tiliqua scincoides',
                'slug' => 'blue-tongued-skink',
                'image_path' => 'species/h1t9P473AQCNCzQre4AUhikjCVUDZGSEeTFvd3BQ.jpg',
                'difficulty_level' => 'easy',
                'activity_type' => 'diurnal',
                'adult_size_cm' => 50,
                'lifespan_years' => 20,
                'description' => 'Плотная австралийская ящерица с ярко-синим языком. Неконфликтная, медлительная, '
                    .'хорошо переносит контакт. Всеядная: практичный вид для тех, кто не хочет возиться с мелкими насекомыми.',
                'care_guide' => [
                    'enclosure_type' => 'horizontal',
                    'min_length_cm' => 90,
                    'min_width_cm' => 45,
                    'min_height_cm' => 45,
                    'temp_warm_min' => 30,
                    'temp_warm_max' => 35,
                    'temp_cool_min' => 22,
                    'temp_cool_max' => 25,
                    'humidity_min' => 40,
                    'humidity_max' => 60,
                    'uvb_required' => true,
                    'uvb_rating' => 'UVB 5.0–10.0',
                    'diet_summary' => 'Всеядная: готовая фруктовая смесь с кальцием, влажный корм, '
                        .'изредка крупные насекомые или улитки. Мелкие сверчки не нужны.',
                    'live_food_required' => null,
                    'substrate_notes' => 'Кокосовое волокно или земля без удобрений, толщина 5–7 см для копания.',
                ],
                'equipment' => [
                    [$e['vivarium_90x45x45'], true, 'Взрослому сцинку нужен простор.'],
                    [$e['uvb_5'], true, 'УФ для дневного вида обязателен.'],
                    [$e['ceramic_lamp'], true, 'Локальный прогрев в одной точке.'],
                    [$e['thermostat'], true, 'Контроль прогрева.'],
                    [$e['fruit_premix'], true, 'Основа рациона — готовые смеси.'],
                    [$e['thermo_hygro'], true, 'Контроль температуры и влажности.'],
                ],
            ],
            [
                'category' => $categories['poison-frogs'],
                'common_name' => 'Древолаз пятнистый',
                'scientific_name' => 'Dendrobates tinctorius',
                'slug' => 'dyeing-poison-frog',
                'image_path' => 'species/p89fOzonBi0QW4Pn4uC9FKE0Y0CkdnBZkqLzbzVM.jpg',
                'difficulty_level' => 'medium',
                'activity_type' => 'diurnal',
                'adult_size_cm' => 5,
                'lifespan_years' => 10,
                'description' => 'Яркая тропическая лягушка с дневным поведением. Активна при включённом свете, '
                    .'любит высокую влажность и небольшие вертикальные объёмы. Разводится в неволе без токсичности.',
                'care_guide' => [
                    'enclosure_type' => 'vertical',
                    'min_length_cm' => 30,
                    'min_width_cm' => 30,
                    'min_height_cm' => 45,
                    'temp_warm_min' => 22,
                    'temp_warm_max' => 25,
                    'temp_cool_min' => 19,
                    'temp_cool_max' => 21,
                    'humidity_min' => 80,
                    'humidity_max' => 95,
                    'uvb_required' => false,
                    'uvb_rating' => 'UVB 2.0 (по желанию)',
                    'diet_summary' => 'Мелкие живые корма: коллемболы, дрозофилы, пыль сверчков. '
                        .'Кормление ежедневно небольшими порциями.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Сфагнум и лиственный опад, поверх — листья и укрытия. '
                        .'Обязательна дренажная система, чтобы вода не застаивалась.',
                ],
                'equipment' => [
                    [$e['small_vivarium'], true, 'Компактный вертикальный объём — идеален для древолаза.'],
                    [$e['sphagnum'], true, 'Основа влажного субстрата.'],
                    [$e['spray_bottle'], true, 'Опрыскивание 1–2 раза в день обязательно.'],
                    [$e['thermo_hygro'], true, 'Влажность критична, без гигрометра нельзя.'],
                    [$e['calcium_d3'], true, 'Обсыпка кормов.'],
                    [$e['uvb_5'], false, 'Мягкий УФ по желанию, не обязателен.'],
                ],
            ],
            [
                'category' => $categories['geckos'],
                'common_name' => 'Мадагаскарский дневной геккон',
                'scientific_name' => 'Phelsuma grandis',
                'slug' => 'madagascar-day-gecko',
                'image_path' => 'species/PtWeTtBdrSC1QobmDFdu5gyc1MhQg11fggJUkY8C.jpg',
                'difficulty_level' => 'hard',
                'activity_type' => 'diurnal',
                'adult_size_cm' => 30,
                'lifespan_years' => 15,
                'description' => 'Ярко-зелёный древесный геккон, который активен именно днём. '
                    .'Требует сильного УФ, стабильной температуры и строгого контроля влажности — '
                    .'рекомендуется как второй питомец, не первый.',
                'care_guide' => [
                    'enclosure_type' => 'vertical',
                    'min_length_cm' => 45,
                    'min_width_cm' => 45,
                    'min_height_cm' => 60,
                    'temp_warm_min' => 28,
                    'temp_warm_max' => 30,
                    'temp_cool_min' => 23,
                    'temp_cool_max' => 26,
                    'humidity_min' => 60,
                    'humidity_max' => 80,
                    'uvb_required' => true,
                    'uvb_rating' => 'UVB 5.0',
                    'diet_summary' => 'Живые насекомые (сверчки, тараканы) 3 раза в неделю, '
                        .'фруктовое пюре как дополнение. Обсыпка кальцием с D3 обязательна.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Кокосовый субстрат или сфагнум, лианы и укрытия для лазания.',
                ],
                'equipment' => [
                    [$e['vivarium_45x45x60'], true, 'Вертикальный объём обязателен.'],
                    [$e['uvb_5'], true, 'УФ обязателен для дневного вида.'],
                    [$e['thermostat'], true, 'Стабильная температура — критичный параметр.'],
                    [$e['thermo_hygro'], true, 'Контроль температуры и влажности.'],
                    [$e['calcium_d3'], true, 'Обсыпка кормов.'],
                    [$e['spray_bottle'], false, 'Для поддержания влажности.'],
                ],
            ],
            [
                'category' => $categories['snakes'],
                'common_name' => 'Маисовый полоз',
                'scientific_name' => 'Pantherophis guttatus',
                'slug' => 'maisovyi-poloz',
                'image_path' => 'species/Ya0HdB7nDsbW9E3xd3Hz9GcKANgDVxI9OymBUDdw.jpg',
                'difficulty_level' => 'easy',
                'activity_type' => 'crepuscular',
                'adult_size_cm' => 120,
                'lifespan_years' => 15,
                'description' => 'Американская неядовитая змея с ярким окрасом и спокойным нравом. '
                    .'Питается замороженными мышами, не требует живого корма и почти не нуждается в УФ — '
                    .'один из самых удобных змей-питомцев для начинающих.',
                'care_guide' => [
                    'enclosure_type' => 'horizontal',
                    'min_length_cm' => 80,
                    'min_width_cm' => 40,
                    'min_height_cm' => 40,
                    'temp_warm_min' => 30,
                    'temp_warm_max' => 32,
                    'temp_cool_min' => 22,
                    'temp_cool_max' => 24,
                    'humidity_min' => 40,
                    'humidity_max' => 50,
                    'uvb_required' => false,
                    'uvb_rating' => 'UVB 2.0–5.0 (не обязателен)',
                    'diet_summary' => 'Размороженные мыши соответствующего размера (для подрастающих — '
                        .'крысята-голыши) раз в 7–10 дней. Живой корм не обязателен. Всегда чистая вода.',
                    'live_food_required' => false,
                    'substrate_notes' => 'Коврик, бумага или кокосовый субстрат. Толщина укрытий и '
                        .'декор должны позволять змее полностью прятаться.',
                ],
                'equipment' => [
                    [$e['vivarium_80x40x40'], true, 'Взрослому полозу нужен длинный горизонтальный объём.'],
                    [$e['thermo_mat'], true, 'Локальная точка прогрева 30–32°C под одной из укрытий.'],
                    [$e['thermostat'], true, 'Защита от перегрева обязательна.'],
                    [$e['thermo_hygro'], true, 'Контроль градиента температуры.'],
                    [$e['humid_hide'], true, 'Незаменима в период линьки.'],
                    [$e['shelf_liner'], false, 'Простой и моющийся субстрат.'],
                ],
            ],
            [
                'category' => $categories['tree-frogs'],
                'common_name' => 'Австралийская белая квакша',
                'scientific_name' => 'Ranoidea caerulea',
                'slug' => 'avstraliiskaya-belaya-kvaksha',
                'image_path' => 'species/EclsFRHbM2LUOhAkzIudCEgZ96JoaRkaWpIB72oJ.jpg',
                'difficulty_level' => 'easy',
                'activity_type' => 'nocturnal',
                'adult_size_cm' => 10,
                'lifespan_years' => 15,
                'description' => 'Крупная добродушная древесная квакша с мягкой «улыбкой». '
                    .'Ночная, контактная и выносливая — хорошо переносит типичные ошибки новичков с влажностью.',
                'care_guide' => [
                    'enclosure_type' => 'vertical',
                    'min_length_cm' => 45,
                    'min_width_cm' => 45,
                    'min_height_cm' => 60,
                    'temp_warm_min' => 28,
                    'temp_warm_max' => 29,
                    'temp_cool_min' => 22,
                    'temp_cool_max' => 25,
                    'humidity_min' => 50,
                    'humidity_max' => 70,
                    'uvb_required' => false,
                    'uvb_rating' => 'UVB 5.0 (желателен)',
                    'diet_summary' => 'Живые сверчки и тараканы подходящего размера 2–3 раза в неделю, '
                        .'обсыпанные кальцием с D3. Крупным квакшам можно давать тараканов размером до 1 см.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Сфагнум или кокосовое волокно, в котором можно закреплять ветки. '
                        .'Корм лучше давать пинцетом.',
                ],
                'equipment' => [
                    [$e['vivarium_45x45x60'], true, 'Вертикальный объём обязателен для древесного вида.'],
                    [$e['uvb_5'], false, 'УФ желателен, но не критичен при обсыпке корма кальцием.'],
                    [$e['sphagnum'], true, 'Для влажности и подстилки.'],
                    [$e['spray_bottle'], true, 'Опрыскивание вечером обязательно.'],
                    [$e['calcium_d3'], true, 'Каждое кормление обсыпать насекомых.'],
                    [$e['thermo_hygro'], true, 'Влажность и градиент температуры важны.'],
                ],
            ],
            [
                'category' => $categories['geckos'],
                'common_name' => 'Траурный геккон',
                'scientific_name' => 'Lepidodactylus lugubris',
                'slug' => 'traurnyi-gekkon',
                'image_path' => 'species/tfsWmeHnTX76BhzRvsAybOj6rTFlYgBXaFMPXUnW.png',
                'difficulty_level' => 'easy',
                'activity_type' => 'nocturnal',
                'adult_size_cm' => 9,
                'lifespan_years' => 10,
                'description' => 'Мелкий партеногенетический геккон: все особи — самки, которые размножаются '
                    .'без самца. Ночной, социальный, хорошо живёт группой. Рацион смешанный: пюре и мелкие насекомые.',
                'care_guide' => [
                    'enclosure_type' => 'cube',
                    'min_length_cm' => 30,
                    'min_width_cm' => 30,
                    'min_height_cm' => 30,
                    'temp_warm_min' => 24,
                    'temp_warm_max' => 26,
                    'temp_cool_min' => 22,
                    'temp_cool_max' => 24,
                    'humidity_min' => 60,
                    'humidity_max' => 80,
                    'uvb_required' => false,
                    'uvb_rating' => 'UVB 2.0–5.0 (опционально)',
                    'diet_summary' => 'Фруктовые пюре Repashy или Pangea как основа рациона и мелкие '
                        .'насекомые: дрозофила, микросверчок. Кормление 2–3 раза в неделю.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Кокосовый субстрат или сфагнум. Комнатная температура без '
                        .'сильной точки прогрева — вид не переносит жару.',
                ],
                'equipment' => [
                    [$e['cube_vivarium_30x30x30'], true, 'Куб-террариум подходит для группы взрослых особей.'],
                    [$e['pangea'], true, 'Основа рациона.'],
                    [$e['sphagnum'], true, 'Для влажности 60–80%.'],
                    [$e['spray_bottle'], true, 'Вечернее опрыскивание.'],
                    [$e['hygro_analog'], true, 'Контроль влажности обязателен.'],
                    [$e['calcium_d3'], false, 'Добавлять в пюре и при обсыпке насекомых.'],
                ],
            ],
            [
                'category' => $categories['salamanders-newts'],
                'common_name' => 'Иглистый тритон',
                'scientific_name' => 'Pleurodeles waltl',
                'slug' => 'iglistyi-triton',
                'image_path' => 'species/tbgy7YWGTqxmuvyGyT76l6kMiSd7HD2ZTuXV5wIe.jpg',
                'difficulty_level' => 'easy',
                'activity_type' => 'diurnal',
                'adult_size_cm' => 20,
                'lifespan_years' => 12,
                'description' => 'Крупный европейский тритон с острыми рёбрами, которые при защите прокалывают кожу. '
                    .'Почти целиком водный, выносливый и активный днём. Главное условие — прохладная вода.',
                'care_guide' => [
                    'enclosure_type' => 'aquaterrarium',
                    'min_length_cm' => 60,
                    'min_width_cm' => 30,
                    'min_height_cm' => 35,
                    'temp_warm_min' => 20,
                    'temp_warm_max' => 22,
                    'temp_cool_min' => 18,
                    'temp_cool_max' => 20,
                    'humidity_min' => 70,
                    'humidity_max' => 90,
                    'uvb_required' => false,
                    'uvb_rating' => null,
                    'diet_summary' => 'Мотыль, дождевые черви, кусочки рыбы, специальный тонущий '
                        .'гранулят и мелкие насекомые с пинцета. Кормление 2–3 раза в неделю.',
                    'live_food_required' => null,
                    'substrate_notes' => 'Аквариум с островком суши: песок или крупная галька, '
                        .'укрытия-трубы. Температура воды строго 18–22°C, перегрев опасен.',
                ],
                'equipment' => [
                    [$e['aquarium_60x30x35'], true, 'Аквариум-основа для акватеррариума с островком суши.'],
                    [$e['aquarium_filter'], true, 'Чистая вода и аэрация обязательны.'],
                    [$e['thermo_hygro'], true, 'Контроль температуры воды — критично.'],
                    [$e['spray_bottle'], false, 'Для поддержания влажности на островке.'],
                    [$e['sphagnum'], false, 'Влажный мох на островке суши.'],
                ],
            ],
            [
                'category' => $categories['chameleons'],
                'common_name' => 'Йеменский хамелеон',
                'scientific_name' => 'Chamaeleo calyptratus',
                'slug' => 'yemenskiy-hameleon',
                'image_path' => 'species/B9gg8iRjetbZPXVO5mneFz3xdJG28DshRBb1Up6e.jpg',
                'difficulty_level' => 'hard',
                'activity_type' => 'diurnal',
                'adult_size_cm' => 45,
                'lifespan_years' => 6,
                'description' => 'Аравийский хамелеон с высоким «шлемом» и выразительной мимикой. Дневной, '
                    .'территориальный, требует сильного УФ, высокой вентиляции и капельного полива. '
                    .'Не подходит для первого питомца.',
                'care_guide' => [
                    'enclosure_type' => 'vertical',
                    'min_length_cm' => 60,
                    'min_width_cm' => 45,
                    'min_height_cm' => 90,
                    'temp_warm_min' => 32,
                    'temp_warm_max' => 35,
                    'temp_cool_min' => 22,
                    'temp_cool_max' => 25,
                    'humidity_min' => 50,
                    'humidity_max' => 60,
                    'uvb_required' => true,
                    'uvb_rating' => 'UVB 10.0 (T5)',
                    'diet_summary' => 'Сверчки и саранча, обсыпанные кальцием с D3, 5–6 раз в неделю. '
                        .'Зелень: листья салата, одуванчик, гибискус. Пить только капли с листьев — поилки не воспринимает.',
                    'live_food_required' => true,
                    'substrate_notes' => 'Сетчатый террариум без грунта или с минимальным поддоном. '
                        .'Лианы и ветки для лазания, вентиляция без застоя влажного воздуха.',
                ],
                'equipment' => [
                    [$e['mess_terrarium_60x45x90'], true, 'Сетчатый вертикальный террариум обязателен для вентиляции.'],
                    [$e['uvb_10'], true, 'Мощный UVB 10.0 (T5) обязателен для синтеза витамина D3.'],
                    [$e['ceramic_lamp'], true, 'Точка прогрева 32–35°C в верхней части.'],
                    [$e['thermostat'], true, 'Защита от перегрева обязательна.'],
                    [$e['drip_waterer'], true, 'Капельная поилка — основной источник воды.'],
                    [$e['calcium_d3'], true, 'Обсыпка кормов обязательно.'],
                    [$e['thermo_hygro'], true, 'Контроль градиента температуры и влажности.'],
                    [$e['spray_bottle'], false, 'Утренний туман для влажности.'],
                ],
            ],
        ];
    }

    /**
     * Create or update a single species (and its care guide + equipment pivot).
     *
     * @param  array<string, mixed>  $definition
     */
    private function seedSpecies(array $definition): Species
    {
        $species = Species::query()->updateOrCreate(
            ['slug' => $definition['slug']],
            [
                'category_id' => $definition['category']->id,
                'common_name' => $definition['common_name'],
                'scientific_name' => $definition['scientific_name'],
                'difficulty_level' => $definition['difficulty_level'],
                'activity_type' => $definition['activity_type'],
                'adult_size_cm' => $definition['adult_size_cm'],
                'lifespan_years' => $definition['lifespan_years'],
                'description' => $definition['description'],
            ],
        );

        if ($species->wasRecentlyCreated) {
            $species->update(['image_path' => $definition['image_path']]);
        }

        $species->careGuide()->updateOrCreate([], $definition['care_guide']);

        $pivot = [];

        foreach ($definition['equipment'] as [$item, $mandatory, $comment]) {
            $pivot[$item->id] = [
                'is_mandatory' => $mandatory,
                'comment' => $comment,
            ];
        }

        // sync (not syncWithoutDetaching) keeps the seeder idempotent and drops
        // stale links if an item is removed from the definition above.
        $species->equipment()->sync($pivot);

        return $species;
    }

    /**
     * Add every seeded species to the demo user's favorites (without duplicates).
     *
     * @param  array<int, int>  $speciesIds
     */
    private function seedFavorites(array $speciesIds): void
    {
        $user = User::query()->where('email', 'test@example.com')->first()
            ?? User::query()->first();

        if ($user === null) {
            return;
        }

        $user->favorites()->syncWithoutDetaching($speciesIds);
    }
}
