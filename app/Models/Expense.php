<?php

namespace App\Models;

use App\Models\PurchaseInvoice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $fillable = ['madin_id','entag_ERF_id', 'cach_id', 'bank_id', 'cach_name', 'bank_name', 'note','branch_id', 'date', 'base_currency_id', 'currency_id', 'exchange_rate', 'usd_rate', 'cash_original', 'bank_original'];

    protected $casts = [
        'date' => 'date',
        'exchange_rate' => 'decimal:8',
        'usd_rate' => 'decimal:8',
        'cash_original' => 'decimal:2',
        'bank_original' => 'decimal:2',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency_id');
    }

    public function cach(): BelongsTo
    {
        return $this->belongsTo(Tree4::class,'cach_id');
    }

    public function bankName(): BelongsTo
    {
        return $this->belongsTo(Tree4::class,'bank_id');
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class,'entag_ERF_id','id');
    }    

    public function madin()
    {
        return $this->belongsTo(Tree4::class,'madin_id');
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(Restriction::class, 'expense_id');
    }
}
