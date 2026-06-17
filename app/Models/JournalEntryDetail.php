<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalEntryDetail extends Model
{
    protected $table = 'journal_entry_details';

    public $timestamps = false;

    protected $fillable = [
        'journal_entry_id',
        'account_id',
        'debit',
        'credit',
        'remarks',
    ];

    public function journal() {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function account() {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    
}
