<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    protected $fillable = ['barcode', 'name', 'name_en', 'category_id', 'product_type_id', 'reorder_level', 'unit_reorder_level', 'status', 'expire_date'];

    protected $casts = [
        'stock_id' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(related: Category::class);
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'product_units')->withPivot('price_usd','price_purchase_usd','price', 'price_purchase', 'conversion_factor');
    }

    public function stocks(): BelongsToMany
    {
        return $this->belongsToMany(Stock::class, 'product_stocks')->withPivot('quantity', 'unit_stock');
    }

    public function convertQuantity($quantity)
    {
        $units = $this->units->sortByDesc(fn($unit) => $unit->pivot->conversion_factor);

        // حالة الكمية صفر أو سالبة
        if ($quantity <= 0) {
            $smallestUnit = $this->units->sortBy(fn($unit) => $unit->pivot->conversion_factor)->first();
            return "{$quantity} {$smallestUnit->name}";
        }

        $result = [];

        foreach ($units as $unit) {
            if ($quantity >= $unit->pivot->conversion_factor) {
                $count = floor($quantity / $unit->pivot->conversion_factor);
                $quantity = $quantity % $unit->pivot->conversion_factor;
                $result[] = "$count {$unit->name}";
            }
        }

        return implode(' و ', $result);
    }

    public function movements()
    {
        return $this->hasMany(ProductCard::class, 'product_id');
    }

    public function stockDetails()
    {
        return $this->hasMany(StockDetail::class, 'product_id');
    }

    public function recipe()
    {
        return $this->hasOne(ProductRecipe::class, 'product_id');
    }
}
