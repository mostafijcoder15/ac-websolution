<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'item_type',
        'service_type',
        'billing_cycle', // monthly-yearly
        'status',
    ];

    public function category(){
        return $this->belongsTo(ServiceCategory::class);
    }
}
