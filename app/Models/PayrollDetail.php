<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollDetail extends Model
{
    protected $fillable = [
        'payroll_month_id', 'employee_id',
        'total_working_days', 'present_days', 'absent_days',
        'leave_days', 'holiday_days', 'ot_hours', 'late_minutes',
        'basic_salary', 'house_rent_allowance', 'medical_allowance',
        'transport_allowance', 'mobile_allowance', 'other_allowance',
        'ot_amount', 'bonus_amount', 'gross_salary',
        'absent_deduction', 'late_deduction',
        'provident_fund_employee', 'provident_fund_employer',
        'income_tax', 'loan_installment', 'advance_deduction',
        'other_deduction', 'total_deduction', 'net_salary',
        'payment_status', 'payment_method', 'payment_date',
        'transaction_reference', 'payment_notes', 'paid_by', 'paid_at',
        'payment_journal_entry_id','pf_payment_journal_entry_id'
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'payment_date' => 'date:Y-m-d',
    ];

    public function payrollMonth()
    {
        return $this->belongsTo(PayrollMonth::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
