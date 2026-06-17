<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChartOfAccount extends Model
{
    protected $table = 'chart_of_accounts';

    protected $fillable = [
        'account_code',
        'account_name',
        'account_type',
        'account_category',
        'parent_id',
        'level',
        'opening_balance',
        'current_balance',
        'is_active',
    ];

    public function parent() {
        return $this->belongsTo(ChartOfAccount::class, 'parent_id');
    }

    public function children() {
        return $this->hasMany(ChartOfAccount::class, 'parent_id');
    }

    public function journalDetails()
    {
        return $this->hasMany(JournalEntryDetail::class, 'account_id');
    }

    // Scope for active accounts
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    // Get account type label
    public function getAccountTypeLabelAttribute()
    {
        $labels = [
            'Asset' => 'Assets',
            'Liability' => 'Liabilities',
            'Equity' => 'Equity',
            'Income' => 'Income',
            'Expense' => 'Expenses'
        ];

        return $labels[$this->account_type] ?? $this->account_type;
    }



    // public function journalEntries() {
    //     return $this->hasMany(JournalEntryDetail::class, 'account_id');
    // }
}
