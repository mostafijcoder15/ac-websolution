<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProvidentFund extends Model
{
    protected $fillable = [
        'employee_id',
        'payroll_detail_id',
        'year',
        'month',
        'employee_contribution',
        'employer_contribution',
        'total_contribution',
        'interest_amount',
        'cumulative_balance',
        'status',
    ];
}
