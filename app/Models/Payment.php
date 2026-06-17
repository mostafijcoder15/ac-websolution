<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'invoice_id',
        'client_id',
        'amount',
        'payment_date',
        'payment_method',
        'reference_no',
        'notes',
        'bank_id',
        'branch_id',
        'account_no',
        'mobile_bank_id',
        'mobile_account_id',
        'mobile_account_no',
        'journal_entry_id',
    ];

    // 🔗 Relationships
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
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
}
