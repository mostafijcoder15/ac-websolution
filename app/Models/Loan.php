<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    protected $fillable = [
        'loan_category',
        'loan_sub_type',
        'bank_id',
        'nbfi_id',
        'investor_id',
        'loan_amount',
        'interest_rate',
        'start_date',
        'end_date',
        'status',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    } 

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    public function nbfi()
    {
        return $this->belongsTo(MicrofinanceInstitute::class, 'nbfi_id');
    }
}
