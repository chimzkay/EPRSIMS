<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'item_name',
        'category',
        'item_type',
        'unit_of_measure',
        'current_quantity',
        'is_active',
    ];

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function assets()
    {
        return $this->hasMany(AssetRegister::class);
    }
}
