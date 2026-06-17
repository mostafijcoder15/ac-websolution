<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseDetail extends Model
{
    protected $table = 'purchase_details';

    public $timestamps = false;

    protected $fillable = [
        'voucher_id',
        'service_id',
        'quantity',
        'unit_price',
        'total_price',
    ];

    /* ================= Relationships ================= */

    // Each purchase detail belongs to a voucher
    public function voucher()
    {
        return $this->belongsTo(PurchaseVoucher::class, 'voucher_id');
    }

    // Each purchase detail belongs to a service
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
