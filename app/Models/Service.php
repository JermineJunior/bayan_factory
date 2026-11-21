<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['name', 'price', 'status'];

    public function recipeServices(): HasMany
    {
        return $this->hasMany(ProductRecipeService::class);
    }

    public function scopeStatusActive($query)
    {
        return $query->whereStatus(1);
    }
}
