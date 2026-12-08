<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    protected $fillable = [
        'currency_id',
        'rate',
        'effective_date',
        'created_by',
    ];

    protected $casts = [
        'rate' => 'decimal:8',
        'effective_date' => 'date',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function formatRate(mixed $rate, bool $thousands = true): string
    {
        if ($rate === null || $rate === '') {
            return '';
        }

        $formatted = number_format((float) $rate, 8, '.', $thousands ? ',' : '');

        if (str_contains($formatted, '.')) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted;
    }

    public static function forDate(int $currencyId, $date): ?self
    {
        $targetDate = Carbon::parse($date)->toDateString();

        $beforeOrOn = static::query()
            ->where('currency_id', $currencyId)
            ->whereDate('effective_date', '<=', $targetDate)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();

        if ($beforeOrOn) {
            return $beforeOrOn;
        }

        return static::query()
            ->where('currency_id', $currencyId)
            ->whereDate('effective_date', '>', $targetDate)
            ->orderBy('effective_date')
            ->orderByDesc('id')
            ->first();
    }

    public static function rateFor(int $currencyId, $date): ?string
    {
        $currency = Currency::find($currencyId);

        if (!$currency) {
            return null;
        }

        if ($currency->is_base) {
            return '1';
        }

        $match = static::forDate($currencyId, $date);

        return $match !== null ? static::formatRate($match->rate, false) : null;
    }

    public static function usdRateFor($date): ?string
    {
        static $cache = [];

        $reference = Currency::reference();

        if (!$reference) {
            return null;
        }

        $targetDate = Carbon::parse($date)->toDateString();
        $cacheKey = $reference->id . '|' . $targetDate;

        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $match = static::forDate($reference->id, $targetDate);
        $cache[$cacheKey] = $match !== null ? static::formatRate($match->rate, false) : null;

        return $cache[$cacheKey];
    }
}
