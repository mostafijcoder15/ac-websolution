<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollMonth extends Model
{
    protected $fillable = [
        'year', 'month', 'salary_month', 'status',
        'payment_date', 'approved_by', 'approved_at',
        'created_by', 'notes','journal_entry_id',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'salary_month' => 'date:Y-m-d',
    ];

    public function payrollDetails()
    {
        return $this->hasMany(PayrollDetail::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getMonthLabelAttribute()
    {
        $months = [
            1=>'January', 2=>'February', 3=>'March', 4=>'April',
            5=>'May', 6=>'June', 7=>'July', 8=>'August',
            9=>'September', 10=>'October', 11=>'November', 12=>'December'
        ];
        return ($months[$this->month] ?? '') . ' ' . $this->year;
    }
}
