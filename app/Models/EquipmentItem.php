<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'category', 'approx_price_rub', 'description'])]
class EquipmentItem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approx_price_rub' => 'integer',
        ];
    }

    /**
     * Species the item is recommended for.
     */
    public function species(): BelongsToMany
    {
        return $this->belongsToMany(Species::class, 'species_equipment')
            ->withPivot(['is_mandatory', 'comment'])
            ->withTimestamps();
    }
}
