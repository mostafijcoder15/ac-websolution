<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    protected $fillable = [
        'bank_name',
        'bank_type',
        'short_name',
        'bank_code',
        'currency_type',
        'status',
    ];
}
