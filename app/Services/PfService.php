<?php
 

namespace App\Services;

use App\Models\PfPolicy;
use App\Models\PayrollDetail;
use App\Models\ProvidentFund;

class PfService
{
    public function resolveContribution(float $grossSalary, ?int $overridePolicyId = null): array
    {
        $policy = PfPolicy::resolveForSalary($grossSalary, $overridePolicyId);

        if (!$policy) {
            return ['employee' => 0.0, 'employer' => 0.0];
        }

        return [
            'employee' => (float) $policy->employee_contribution,
            'employer' => (float) $policy->employer_contribution,
        ];
    }

    public function recordEntry(PayrollDetail $detail): void
    {
        if ($detail->provident_fund_employee <= 0 && $detail->provident_fund_employer <= 0) {
            return;
        }

        $previousBalance = ProvidentFund::where('employee_id', $detail->employee_id)
            ->where('status', 'active')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->value('cumulative_balance') ?? 0;

        $totalContribution = $detail->provident_fund_employee + $detail->provident_fund_employer;

        ProvidentFund::updateOrCreate(
            [
                'employee_id' => $detail->employee_id,
                'year'        => $detail->payrollMonth->year,
                'month'       => $detail->payrollMonth->month,
            ],
            [
                'payroll_detail_id'     => $detail->id,
                'employee_contribution' => $detail->provident_fund_employee,
                'employer_contribution' => $detail->provident_fund_employer,
                'total_contribution'    => $totalContribution,
                'interest_amount'       => 0,
                'cumulative_balance'    => $previousBalance + $totalContribution,
                'status'                => 'active',
            ]
        );
    }
}
