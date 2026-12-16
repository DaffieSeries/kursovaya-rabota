<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_guides', function (Blueprint $table) {
            $table->boolean('live_food_required')->nullable();
        });

        // Backfill only records whose diet still matches the original catalog entry.
        $originalDiets = [
            'leopard-gecko' => [true,
                'Живые насекомые: сверчки, тараканы, мучной хрущ. 2–3 раза в неделю, '
                    .'обильно обсыпать кальцием с D3, в террариуме всегда должна быть чистая вода.',
            ],
            'crested-gecko' => [false,
                'Фруктовое пюре Repashy или Pangea как основа рациона, 2–3 раза в неделю. '
                    .'Изредка пыль сверчков в качестве лакомства и обогащения рациона.',
            ],
            'red-eyed-tree-frog' => [true,
                'Живые сверчки и тараканы подходящего размера 2–3 раза в неделю, '
                    .'обильно обсыпанные кальцием с D3. В террариуме всегда должна быть вода.',
            ],
            'bearded-dragon' => [true,
                'Всеядная: живые насекомые (сверчки, тараканы) 2–3 раза в неделю летом, '
                    .'салат, тёртая тыква и кабачок. Молодым особям больше белка, взрослым — больше зелени.',
            ],
            'dyeing-poison-frog' => [true,
                'Мелкие живые корма: коллемболы, дрозофилы, пыль сверчков. '
                    .'Кормление ежедневно небольшими порциями.',
            ],
            'madagascar-day-gecko' => [true,
                'Живые насекомые (сверчки, тараканы) 3 раза в неделю, '
                    .'фруктовое пюре как дополнение. Обсыпка кальцием с D3 обязательна.',
            ],
            'maisovyi-poloz' => [false,
                'Размороженные мыши соответствующего размера (для подрастающих — '
                    .'крысята-голыши) раз в 7–10 дней. Живой корм не обязателен. Всегда чистая вода.',
            ],
            'avstraliiskaya-belaya-kvaksha' => [true,
                'Живые сверчки и тараканы подходящего размера 2–3 раза в неделю, '
                    .'обсыпанные кальцием с D3. Крупным квакшам можно давать тараканов размером до 1 см.',
            ],
            'traurnyi-gekkon' => [true,
                'Фруктовые пюре Repashy или Pangea как основа рациона и мелкие '
                    .'насекомые: дрозофила, микросверчок. Кормление 2–3 раза в неделю.',
            ],
            'yemenskiy-hameleon' => [true,
                'Сверчки и саранча, обсыпанные кальцием с D3, 5–6 раз в неделю. '
                    .'Зелень: листья салата, одуванчик, гибискус. Пить только капли с листьев — поилки не воспринимает.',
            ],
        ];

        foreach ($originalDiets as $slug => [$liveFoodRequired, $dietSummary]) {
            DB::table('care_guides')
                ->whereIn('species_id', DB::table('species')->select('id')->where('slug', $slug))
                ->where('diet_summary', $dietSummary)
                ->update(['live_food_required' => $liveFoodRequired]);
        }
    }

    public function down(): void
    {
        Schema::table('care_guides', function (Blueprint $table) {
            $table->dropColumn('live_food_required');
        });
    }
};
