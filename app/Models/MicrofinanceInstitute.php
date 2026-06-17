<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MicrofinanceInstitute extends Model
{
    protected $table = 'microfinance_institutes';
    protected $fillable = [
        'name','code','contact_person','phone','email','address','status'
    ];

}
