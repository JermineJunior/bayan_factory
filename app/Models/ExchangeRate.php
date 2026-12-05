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

    public static function rateFor(int $currencyId, $date): ?string
    {
        $currency = Currency::find($currencyId);

        if (!$currency) {
            return null;
        }

        if ($currency->is_base) {
            return '1';
        }

        $rate = static::query()
            ->where('currency_id', $currencyId)
            ->whereDate('effective_date', '<=', Carbon::parse($date)->toDateString())
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->value('rate');

        return $rate !== null ? static::formatRate($rate, false) : null;
    }
}
