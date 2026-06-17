<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankBranch extends Model
{
    protected $fillable = [
        'bank_id',
        'name',
        'branch_type',
        'bank_account_no',
        'account_type',
        'account_holder_type',
        'branch_code',
        'phone',
        'email',
        'address',
        'status',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

}
