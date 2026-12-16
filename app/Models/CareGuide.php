<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'species_id',
    'enclosure_type',
    'min_length_cm',
    'min_width_cm',
    'min_height_cm',
    'temp_warm_min',
    'temp_warm_max',
    'temp_cool_min',
    'temp_cool_max',
    'humidity_min',
    'humidity_max',
    'uvb_required',
    'uvb_rating',
    'diet_summary',
    'live_food_required',
    'substrate_notes',
])]
class CareGuide extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_length_cm' => 'integer',
            'min_width_cm' => 'integer',
            'min_height_cm' => 'integer',
            'temp_warm_min' => 'integer',
            'temp_warm_max' => 'integer',
            'temp_cool_min' => 'integer',
            'temp_cool_max' => 'integer',
            'humidity_min' => 'integer',
            'humidity_max' => 'integer',
            'uvb_required' => 'boolean',
            'live_food_required' => 'boolean',
        ];
    }

    /**
     * The species the guide belongs to.
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }
}
