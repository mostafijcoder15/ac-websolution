<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    protected $table = 'journal_entries';

    protected $fillable = [
        'voucher_no',
        'transaction_date',
        'transaction_type',
        'description',
    ];
    
    public function details()
    {
        return $this->hasMany(JournalEntryDetail::class, 'journal_entry_id', 'id');
    }
}
