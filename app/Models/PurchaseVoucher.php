<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseVoucher extends Model
{
    protected $table = 'purchase_vouchers';

    protected $fillable = [
        'voucher_no',
        'item_type',
        'vendor_id',
        'voucher_date',
        'total_amount',
        'payment_type',
        'remarks',
        'currency',
        'exchange_rate',
        'dual_currency_amount',
        'total_amount_bdt',
        'status',
        'bank_id',
        'branch_id',
        'account_no',
        'mobile_bank_id',
        'mobile_account_id',
        'mobile_account_no',
        'journal_entry_id'

    ];

    /* ================= Relationships ================= */

    // One voucher has many purchase details
    public function purchaseDetails()
    {
        return $this->hasMany(PurchaseDetail::class, 'voucher_id');
    }

    public function vendor(){
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }


    public function bank(){
        return $this->belongsTo(Bank::class, 'bank_id','id');
    }

    public function branch(){
        return $this->belongsTo(BankBranch::class, 'branch_id','id');
    }

    public function mobileBank(){
        return $this->belongsTo(Bank::class, 'mobile_bank_id','id');
    }

    public function mobileAccount(){
        return $this->belongsTo(BankBranch::class, 'mobile_account_id','id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
    
}
