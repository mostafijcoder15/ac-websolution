<?php
namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollDetail;
use App\Models\PayrollMonth;
use Carbon\Carbon;

class PayrollService
{
    public function __construct(protected PfService $pfService) {}

    public function generate(
        PayrollMonth $payrollMonth,
        array $employeeIds = [],
        array $pfOverrides = [],
        array $incomeTaxes = []   // ✅ নতুন প্যারামিটার — page থেকে income tax override আসবে
    ): int {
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

        // ✅ override এর key গুলো employee id (int) করে নিচ্ছি —
        // request থেকে string key ("5") আসলেও array_key_exists ঠিকভাবে ম্যাচ করে
        $pfOverrides = collect($pfOverrides)->mapWithKeys(
            fn($value, $key) => [(int) $key => $value]
        )->all();

        // ✅ income tax ও numeric করে নিচ্ছি — key int, value float
        // (miss হলে ?? 0 — অর্থাৎ Income Tax না দিলে default 0)
        $incomeTaxes = collect($incomeTaxes)->mapWithKeys(
            fn($value, $key) => [(int) $key => (float) ($value ?? 0)]
        )->all();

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

            // ✅ override key set আছে কিনা চেক করছি (array_key_exists, isset/?? না)
            // কারণ isset/?? null value কে "নেই" ধরে নেয়, ফলে ইউজার "No PF"
            // সিলেক্ট করে null পাঠালেও এটা আগের default policy তে fallback করে ফেলত।
            $hasOverride = array_key_exists($employee->id, $pfOverrides);

            if ($hasOverride && is_null($pfOverrides[$employee->id])) {
                // ইউজার এই employee এর জন্য explicitly "No PF" সিলেক্ট করেছে
                $pf = ['employee' => 0.0, 'employer' => 0.0];
            } else {
                // override করা হয়নি অথবা override এ নির্দিষ্ট policy id দেওয়া আছে
                $overridePolicyId = $hasOverride
                    ? $pfOverrides[$employee->id]
                    : ($salary->pf_policy_id ?? null);

                // ✅ PF calculate
                $pf = $this->pfService->resolveContribution(
                    grossSalary: $grossSalary,
                    overridePolicyId: $overridePolicyId
                );
            }

            // ✅ Income tax override — page থেকে না পাঠালে 0 ধরা হবে
            $incomeTax = (float) ($incomeTaxes[$employee->id] ?? 0);

            // ✅ $pf এবং $incomeTax pass করুন
            $detail = $this->createPayrollDetail(
                $employee,
                $salary,
                $payrollMonth,
                $pf,           // ← PF employee/employer
                $incomeTax     // ← Income tax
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
        array $pf = ['employee' => 0, 'employer' => 0],  // ← receive করুন
        float $incomeTax = 0.0                            // ← receive করুন
    ): PayrollDetail {

        $gross = (float) $salary->gross_salary;

        // আপনার existing deduction calculations...
        $absentDeduction  = 0; // আপনার logic
        $lateDeduction    = 0; // আপনার logic
        // $incomeTax এখন parameter হিসেবে আসছে (page থেকে manual entry) — এখানে আর হার্ডকোড করা হচ্ছে না
        $loanInstallment  = 0; // আপনার logic
        $advanceDeduction = 0; // আপনার logic
        $otherDeduction   = 0; // আপনার logic

        // ✅ PF employee অংশ + Income tax deduction এ যোগ হবে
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
            'income_tax'                => $incomeTax,        // ✅ manual entry থেকে
            'loan_installment'          => $loanInstallment,
            'advance_deduction'         => $advanceDeduction,
            'other_deduction'           => $otherDeduction,
            'total_deduction'           => $totalDeduction,
            'net_salary'                => $netSalary,
            'payment_status'            => 'unpaid',
        ]);
    }

     
}
