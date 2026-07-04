<?php
namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollDetail;
use App\Models\PayrollMonth;
use Carbon\Carbon;

class PayrollService
{
    public function __construct(protected PfService $pfService) {}

    public function generate(PayrollMonth $payrollMonth, array $employeeIds = [], array $pfOverrides = []): int
    {
        $startDate = Carbon::create($payrollMonth->year, $payrollMonth->month, 1)->startOfMonth();
        $endDate   = $startDate->copy()->endOfMonth();

        $query = Employee::where('status', 'active')
            ->with([
                'salaryStructures' => fn($q) => $q->where('is_active', true)->latest(),
            ]);

        // নির্দিষ্ট employees নাকি সবাই
        if (!empty($employeeIds)) {
            $query->whereIn('id', $employeeIds);
        }

        $employees = $query->get();
        $generated = 0;

        foreach ($employees as $employee) {
            // Already generated হলে skip
            $exists = PayrollDetail::where('payroll_month_id', $payrollMonth->id)
                ->where('employee_id', $employee->id)
                ->exists();
            if ($exists) continue;

            $salary = $employee->salaryStructures->first();
            if (!$salary) continue;

            // ✅ $grossSalary সঠিকভাবে define
            $grossSalary = (float) $salary->gross_salary;

            // ✅ overridePolicyId: page থেকে আসলে সেটা, নয়তো salary structure এর টা
            $overridePolicyId = $pfOverrides[$employee->id]
                                ?? $salary->pf_policy_id
                                ?? null;

            // ✅ PF calculate
            $pf = $this->pfService->resolveContribution(
                grossSalary: $grossSalary,
                overridePolicyId: $overridePolicyId
            );


            // ✅ $pf pass করুন
            $detail = $this->createPayrollDetail(
                $employee,
                $salary,
                $payrollMonth,
                $pf           // ← এখানে pass
            );

            // ✅ PF ledger entry
            $this->pfService->recordEntry($detail);

            $generated++;

        }

        return $generated;
    }

    private function createPayrollDetail(
        Employee $employee,
        $salary,
        PayrollMonth $payrollMonth,
        array $pf = ['employee' => 0, 'employer' => 0]  // ← receive করুন
    ): PayrollDetail {

        $gross = (float) $salary->gross_salary;

        // আপনার existing deduction calculations...
        $absentDeduction  = 0; // আপনার logic
        $lateDeduction    = 0; // আপনার logic
        $incomeTax        = 0; // আপনার logic
        $loanInstallment  = 0; // আপনার logic
        $advanceDeduction = 0; // আপনার logic
        $otherDeduction   = 0; // আপনার logic

        // ✅ PF employee অংশ deduction এ যোগ হবে
        $totalDeduction = $absentDeduction
                        + $lateDeduction
                        + $pf['employee']     // ← employee এর PF কাটবে
                        + $incomeTax
                        + $loanInstallment
                        + $advanceDeduction
                        + $otherDeduction;

        $netSalary = $gross - $totalDeduction;

        return PayrollDetail::create([
            'payroll_month_id'          => $payrollMonth->id,
            'employee_id'               => $employee->id,
            'basic_salary'              => $salary->basic_salary,
            'house_rent_allowance'      => $salary->house_rent_allowance,
            'medical_allowance'         => $salary->medical_allowance,
            'transport_allowance'       => $salary->transport_allowance,
            'mobile_allowance'          => $salary->mobile_allowance,
            'other_allowance'           => $salary->other_allowance,
            'gross_salary'              => $gross,
            'absent_deduction'          => $absentDeduction,
            'late_deduction'            => $lateDeduction,
            'provident_fund_employee'   => $pf['employee'],   // ✅
            'provident_fund_employer'   => $pf['employer'],   // ✅
            'income_tax'                => $incomeTax,
            'loan_installment'          => $loanInstallment,
            'advance_deduction'         => $advanceDeduction,
            'other_deduction'           => $otherDeduction,
            'total_deduction'           => $totalDeduction,
            'net_salary'                => $netSalary,
            'payment_status'            => 'unpaid',
        ]);
    }

    // private function createPayrollDetail($employee, $salary, $payrollMonth)
    // {
    //     // আপাতত full month ধরছি
    //     // ভবিষ্যতে Attendance যোগ হলে এখানে attendance data আসবে
    //     $totalWorkingDays = 26;
    //     $presentDays      = 26;
    //     $absentDays       = 0;
    //     $leaveDays        = 0;
    //     $holidayDays      = 0;
    //     $otHours          = 0;
    //     $lateMinutes      = 0;

    //     // Earnings
    //     $basic     = (float) $salary->basic_salary;
    //     $hra       = (float) $salary->house_rent_allowance;
    //     $medical   = (float) $salary->medical_allowance;
    //     $transport = (float) $salary->transport_allowance;
    //     $mobile    = (float) $salary->mobile_allowance;
    //     $other     = (float) $salary->other_allowance;
    //     $otAmount  = 0;
    //     $bonus     = 0; // ভবিষ্যতে Bonus module থেকে আসবে

    //     $gross = $basic + $hra + $medical + $transport + $mobile + $other + $otAmount + $bonus;

    //     // Deductions — আপাতত 0
    //     // ভবিষ্যতে Attendance → absent_deduction, late_deduction
    //     // ভবিষ্যতে Loan → loan_installment
    //     // ভবিষ্যতে Deduction module → other_deduction
    //     $absentDeduction = 0;
    //     $lateDeduction   = 0;
    //     $pfEmployee      = 0; // ভবিষ্যতে PF module
    //     $pfEmployer      = 0;
    //     $tax             = 0; // ভবিষ্যতে Tax module
    //     $loanInstallment = 0;
    //     $advanceDeduction= 0;
    //     $otherDeduction  = 0;

    //     $totalDeduction = $absentDeduction + $lateDeduction + $pfEmployee
    //                     + $tax + $loanInstallment + $advanceDeduction + $otherDeduction;

    //     $netSalary = max(0, $gross - $totalDeduction);

    //     PayrollDetail::create([
    //         'payroll_month_id'        => $payrollMonth->id,
    //         'employee_id'             => $employee->id,
    //         'total_working_days'      => $totalWorkingDays,
    //         'present_days'            => $presentDays,
    //         'absent_days'             => $absentDays,
    //         'leave_days'              => $leaveDays,
    //         'holiday_days'            => $holidayDays,
    //         'ot_hours'                => $otHours,
    //         'late_minutes'            => $lateMinutes,
    //         'basic_salary'            => $basic,
    //         'house_rent_allowance'    => $hra,
    //         'medical_allowance'       => $medical,
    //         'transport_allowance'     => $transport,
    //         'mobile_allowance'        => $mobile,
    //         'other_allowance'         => $other,
    //         'ot_amount'               => $otAmount,
    //         'bonus_amount'            => $bonus,
    //         'gross_salary'            => $gross,
    //         'absent_deduction'        => $absentDeduction,
    //         'late_deduction'          => $lateDeduction,
    //         'provident_fund_employee' => $pfEmployee,
    //         'provident_fund_employer' => $pfEmployer,
    //         'income_tax'              => $tax,
    //         'loan_installment'        => $loanInstallment,
    //         'advance_deduction'       => $advanceDeduction,
    //         'other_deduction'         => $otherDeduction,
    //         'total_deduction'         => $totalDeduction,
    //         'net_salary'              => $netSalary,
    //         'payment_status'          => 'unpaid',
    //     ]);
    // }
}
