<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sales extends Model
{
    protected $fillable = [
        'invoice_no',
        'item_type',
        'vendor_id',
        'client_id',
        'invoice_date',
        'status',
        'payment_type',
        'currency',
        'exchange_rate',
        'bank_id',
        'branch_id',
        'mobile_bank_id',
        'mobile_account_id',
        'mobile_account_no',
        'account_no',
        'sub_total',
        'discount','vat',
        'total_amount',
        'total_amount_bdt',
        'remarks',
        'journal_entry_id'
    ];

    public function itemsDetails()
    {
        return $this->hasMany(SalesItem::class, 'sales_id');
    }

    public function vendor(){
        return $this->belongsTo(Vendor::class,'vendor_id');
    }

    public function client(){
        return $this->belongsTo(Client::class,'client_id');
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
