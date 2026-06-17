<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = [
        'name',
        'country_id',
        'email',
        'phone',
        'status',
        'address',
    ];

    public function country(){
        return $this->belongsTo(Country::class, 'country_id');
    }
}
