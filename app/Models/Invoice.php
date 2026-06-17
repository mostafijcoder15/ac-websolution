<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    const STATUS_DRAFT = 'draft';
    const STATUS_SENT = 'sent';
    const STATUS_PARTIAL = 'partial';
    const STATUS_PAID = 'paid';


    protected $fillable = [
        'invoice_no',
        'item_type',
        'client_id',
        'journal_entry_id',
        'invoice_date',
        'due_date',
        'status',
        'sub_total',
        'discount',
        'vat',
        'total_amount',
        'currency',
        'exchange_rate',
        'notes',
    ];

    // Relationships
    public function itemDetails()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    
    protected $appends = ['due_amount', 'paid_amount']; // Automatically added to JSON responses

    public function getDueAmountAttribute()
    {
        return $this->total_amount - ($this->payments()->sum('amount') ?? 0);
    }

    public function getPaidAmountAttribute()
    {
        return $this->payments()->sum('amount') ?? 0;
    }


}
