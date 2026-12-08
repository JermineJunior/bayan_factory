<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Currency extends Model
{
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'symbol',
        'decimals',
        'is_base',
        'is_active',
    ];

    protected $casts = [
        'is_base' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRateable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_base', false);
    }

    public static function base(): ?self
    {
        static $base = null;

        if ($base === null) {
            $base = static::where('is_base', true)->first();
        }

        return $base;
    }

    public static function reference(): ?self
    {
        static $reference = null;
        static $resolved = false;

        if (!$resolved) {
            $reference = static::query()
                ->where('code', 'USD')
                ->where('is_active', true)
                ->first();
            $resolved = true;
        }

        return $reference;
    }

    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    public function latestExchangeRate(): HasOne
    {
        return $this->hasOne(ExchangeRate::class)->latestOfMany('effective_date');
    }
}
