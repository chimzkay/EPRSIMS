<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequisitionItem extends Model
{
    protected $fillable = [
        'pr_id',
        'item_description',
        'specification',
        'quantity',
        'unit_of_measure',
        'estimated_unit_price',
        'estimated_total',
        'remarks',
    ];

    protected static function booted()
    {
        static::saving(function ($item) {

            // Auto calculate item total
            $item->estimated_total =
                $item->quantity * $item->estimated_unit_price;
        });

        static::saved(function ($item) {

            // Update PR header total
            $total = PurchaseRequisitionItem::where('pr_id', $item->pr_id)
                ->sum('estimated_total');

            PurchaseRequisition::where('id', $item->pr_id)
                ->update([
                    'total_estimated_amount' => $total,
                ]);
        });

        static::deleted(function ($item) {

            // Recalculate after delete
            $total = PurchaseRequisitionItem::where('pr_id', $item->pr_id)
                ->sum('estimated_total');

            PurchaseRequisition::where('id', $item->pr_id)
                ->update([
                    'total_estimated_amount' => $total,
                ]);
        });
    }

    public function purchaseRequisition()
    {
        return $this->belongsTo(PurchaseRequisition::class, 'pr_id');
    }
}
