<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description'])]
class Category extends Model
{
    /**
     * Species belonging to the category.
     */
    public function species(): HasMany
    {
        return $this->hasMany(Species::class);
    }
}
