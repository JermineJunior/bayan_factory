<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Restriction extends Model
{
    protected $fillable = ['tree4_id', 'tree4_code', 'madin', 'dain', 'date', 'node', 'constant_number', 'type', 'sales_invoice_id', 'user_id', 'expense_id', 'revenue_id', 'sale_invoice_id', 'purchase_invoice_id', 'sale_invoice_return_id', 'purchase_invoice_return_id', 'branch_id', 'base_currency_id', 'currency_id', 'exchange_rate', 'usd_rate', 'madin_original', 'dain_original'];

    protected $casts = [
        'exchange_rate' => 'decimal:8',
        'usd_rate' => 'decimal:8',
        'madin_original' => 'decimal:2',
        'dain_original' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Restriction $restriction) {
            $baseId = Currency::base()?->id;

            if ($baseId !== null) {
                $restriction->base_currency_id ??= $baseId;
                $restriction->currency_id ??= $baseId;
            }

            $restriction->exchange_rate ??= 1;
            $restriction->madin_original ??= $restriction->madin ?? 0;
            $restriction->dain_original ??= $restriction->dain ?? 0;

            if ($restriction->usd_rate === null || $restriction->usd_rate === '') {
                $usdCurrencyId = Currency::reference()?->id;
                $currencyId = $restriction->currency_id;

                if ($usdCurrencyId !== null && $currencyId !== null && (int) $currencyId === (int) $usdCurrencyId) {
                    $restriction->usd_rate = $restriction->exchange_rate;
                } else {
                    $restriction->usd_rate = ExchangeRate::usdRateFor($restriction->date ?? now()->toDateString());
                }
            }
        });
    }

    public static function stampCurrency(string $column, int $id, int $currencyId, string $rate, ?string $usdRate = null): void
    {
        $allowedColumns = [
            'sale_invoice_id',
            'sale_invoice_return_id',
            'purchase_invoice_id',
            'purchase_invoice_return_id',
        ];

        if (!in_array($column, $allowedColumns, true)) {
            throw new InvalidArgumentException("Invalid restriction column: {$column}");
        }

        if (!is_numeric($rate) || (float) $rate <= 0) {
            return;
        }

        $baseId = Currency::base()?->id;
        $safeRate = rtrim(rtrim(sprintf('%.8F', (float) $rate), '0'), '.');
        $safeUsdRate = null;

        if ($usdRate !== null && $usdRate !== '' && is_numeric($usdRate) && (float) $usdRate > 0) {
            $safeUsdRate = rtrim(rtrim(sprintf('%.8F', (float) $usdRate), '0'), '.');
        }

        static::query()
            ->where($column, $id)
            ->update([
                'base_currency_id' => $baseId,
                'currency_id' => $currencyId,
                'exchange_rate' => $safeRate,
                'usd_rate' => $safeUsdRate,
                'madin_original' => DB::raw("ROUND(madin / {$safeRate}, 2)"),
                'dain_original' => DB::raw("ROUND(dain / {$safeRate}, 2)"),
            ]);
    }

    public function tree4(): BelongsTo
    {
        return $this->belongsTo(Tree4::class, 'tree4_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency_id');
    }
}
