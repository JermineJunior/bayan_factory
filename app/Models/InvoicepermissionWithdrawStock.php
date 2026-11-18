<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoicepermissionWithdrawStock extends Model
{
    protected $table = "invoic_withdraw_stocks";
    protected $guarded = [];
    
    public function customer()
    {
        return $this->belongsTo(Tree4::class, 'customer_id');
    }
    
}
