<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesItem extends Model
{
    protected $fillable = [
        'sales_id','service_id',
        'quantity','unit_price','total_price'
    ];

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function voucher()
    {
        return $this->belongsTo(Sales::class, 'sales_id');
    }
}
