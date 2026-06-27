<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryGrade extends Model
{
     protected $fillable = [
        'name',
        'code',
        'min_basic',
        'max_basic',
        'hra_percent',
        'medical_allowance',
        'transport_allowance',
        'mobile_allowance',
        'is_active',
    ];

    protected $casts = [
        'min_basic'            => 'decimal:2',
        'max_basic'            => 'decimal:2',
        'hra_percent'          => 'decimal:2',
        'medical_allowance'    => 'decimal:2',
        'transport_allowance'  => 'decimal:2',
        'mobile_allowance'     => 'decimal:2',
        'is_active'            => 'boolean',
    ];
    
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
