<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'category_id',
    'common_name',
    'scientific_name',
    'slug',
    'difficulty_level',
    'activity_type',
    'adult_size_cm',
    'lifespan_years',
    'image_path',
    'description',
])]
class Species extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'adult_size_cm' => 'integer',
            'lifespan_years' => 'integer',
        ];
    }

    /**
     * The category the species belongs to.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The care guide for the species.
     */
    public function careGuide(): HasOne
    {
        return $this->hasOne(CareGuide::class);
    }

    /**
     * Equipment recommended for the species.
     */
    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(EquipmentItem::class, 'species_equipment')
            ->withPivot(['is_mandatory', 'comment'])
            ->withTimestamps();
    }

    /**
     * Users that have added the species to their favorites.
     */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }
}
