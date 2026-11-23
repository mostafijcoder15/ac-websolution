<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContraVoucher extends Model
{
    protected $table = 'contra_vouchers';

    protected $fillable = [
        'voucher_no',
        'voucher_date',
        'from_account_id',
        'to_account_id',
        'amount',
        'description',
    ];

    public function fromAccount()
    {
        return $this->belongsTo(ChartOfAccount::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(ChartOfAccount::class, 'to_account_id');
    }
}
