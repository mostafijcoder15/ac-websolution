<?php
namespace App\Services;

use App\Models\PayrollMonth;
use App\Models\PayrollDetail;
use App\Models\JournalEntry;

class PayrollJournalService
{
    public function __construct(protected JournalService $journalService) {}

    // ① Generate    → কোনো Journal Entry নেই

    // ② Approve     →
    //    Dr. Salary Expense       5101  +30,000
    //    Dr. Staff Welfare Exp    5105     +500   (PF Employer)
    //        Cr. Salary Payable   2300           -29,000  (Net)
    //        Cr. TDS Payable      2600             -500   (Tax)
    //        Cr. Staff Welfare    2500           -1,000   (PF Total)



    // After Payment — সব Payable = 0 ✅
    public function createApprovalEntry(PayrollMonth $payroll, ?string $approveDate = null): JournalEntry
    {
        $details = $payroll->payrollDetails;

        $totalGross       = round($details->sum('gross_salary'), 2);
        $totalNet         = round($details->sum('net_salary'), 2);
        $totalTax         = round($details->sum('income_tax'), 2);
        $totalPfEmployee  = round($details->sum('provident_fund_employee'), 2);
        $totalPfEmployer  = round($details->sum('provident_fund_employer'), 2);
        $totalPf          = $totalPfEmployee + $totalPfEmployer;

        $lines = [];

        // Dr. Salary Expense — Gross amount
        $lines[] = [
            'account_code' => '5101',
            'debit'        => $totalGross,
            'credit'       => 0,
            'remarks'      => "Salary Expense - {$payroll->month_label}",
        ];

        // Dr. Staff Welfare Expense — Employer PF contribution
        if ($totalPfEmployer > 0) {
            $lines[] = [
                'account_code' => '5105',
                'debit'        => $totalPfEmployer,
                'credit'       => 0,
                'remarks'      => "Staff Welfare (PF Employer) - {$payroll->month_label}",
            ];
        }

        // Cr. Salary Payable — Net salary (employee পাবে)
        $lines[] = [
            'account_code' => '2300',
            'debit'        => 0,
            'credit'       => $totalNet,
            'remarks'      => "Salary Payable - {$payroll->month_label}",
        ];

        // Cr. TDS Payable — Income tax
        if ($totalTax > 0) {
            $lines[] = [
                'account_code' => '2600',
                'debit'        => 0,
                'credit'       => $totalTax,
                'remarks'      => "TDS Payable - {$payroll->month_label}",
            ];
        }

        // Cr. Staff Welfare Payable — Total PF (Employee + Employer)
        if ($totalPf > 0) {
            $lines[] = [
                'account_code' => '2500',
                'debit'        => 0,
                'credit'       => $totalPf,
                'remarks'      => "Staff Welfare Payable (PF) - {$payroll->month_label}",
            ];
        }

        $journal = $this->journalService->createEntry(
            transactionType: 'approved',
            description: "Payroll Approval - {$payroll->month_label}",
            lines: $lines,
            voucherNo: 'JV-' . $payroll->year . str_pad($payroll->month, 2, '0', STR_PAD_LEFT),
            transactionDate: $approveDate ?? $payroll->approved_at?->toDateString() ?? now()->toDateString()
        );

        // payroll_months এ journal_entry_id save করুন
        $payroll->update(['journal_entry_id' => $journal->id]);

        return $journal;
    }

    // ③ Payment     →
    //    Dr. Salary Payable       2300  +29,000  ← clear ✅
    //    Dr. TDS Payable          2600    +500   ← clear ✅
    //    Dr. Staff Welfare Pay    2500  +1,000   ← clear ✅
    //        Cr. Main Bank IBBL   1121          -29,500   (Net+Tax)
    //        Cr. Staff Welfare Bk 1122          -1,000    (PF Bank)
    public function createPaymentEntry(PayrollDetail $detail, string $bankAccountCode = '1121'): JournalEntry
    {
        $net         = round((float) $detail->net_salary, 2);
        $tax         = round((float) $detail->income_tax, 2);
        //$pfEmployee  = round((float) $detail->provident_fund_employee, 2);
        //$pfEmployer  = round((float) $detail->provident_fund_employer, 2);
       // $totalPf     = $pfEmployee + $pfEmployer;

        $lines = [];

        // Dr. Salary Payable — Net salary clear
        $lines[] = [
            'account_code' => '2300',
            'debit'        => $net,
            'credit'       => 0,
            'remarks'      => "Salary Payment - {$detail->employee->name} ({$detail->employee->employee_id})",
        ];

          // Dr. TDS Payable — Tax clear
        if ($tax > 0) {
            $lines[] = [
                'account_code' => '2600',
                'debit'        => $tax,
                'credit'       => 0,
                'remarks'      => "TDS Payment - {$detail->employee->name}",
            ];
        }


        // Cr. Main Bank (IBBL) — Net salary + Tax ONLY
        $lines[] = [
            'account_code' => $bankAccountCode,   // 1121
            'debit'        => 0,
            'credit'       => $net + $tax,
            'remarks'      => "IBBL-5635 Payment (Salary + Tax) - {$detail->employee->name}",
        ];

        // Create FIRST Journal Entry: Salary + Tax Payment
        $journalSalary = $this->journalService->createEntry(
            transactionType: 'payment',
            description: "Salary Payment - {$detail->employee->name} - {$detail->payrollMonth->month_label}",
            lines: $lines,
            voucherNo: $this->salaryVoucherNo($detail->payrollMonth->year, $detail->payrollMonth->month),
            transactionDate: $detail->payment_date?->toDateString()
                ?? now()->toDateString()
        );

        // Create SECOND Journal Entry: PF Payment (if any)
        // $journalPf = null;
        // if ($totalPf > 0) {
        //     $linesPf = [
        //         // Dr. Staff Welfare Payable — PF Total clear
        //         [
        //             'account_code' => '2500',
        //             'debit'        => $totalPf,
        //             'credit'       => 0,
        //             'remarks'      => "Staff Welfare Payment (PF) - {$detail->employee->name}",
        //         ],
        //         // Cr. Staff Welfare Bank — PF আলাদা bank এ জমা
        //         [
        //             'account_code' => '1122',         // Staff Welfare Bank
        //             'debit'        => 0,
        //             'credit'       => $totalPf,
        //             'remarks'      => "IBBL-3672 Payment (PF) - {$detail->employee->name}",
        //         ],
        //     ];

        //     $journalPf = $this->journalService->createEntry(
        //         transactionType: 'payment',
        //         description: "PF Payment - {$detail->employee->name} - {$detail->payrollMonth->month_label}",
        //         lines: $linesPf
        //     );
        // }

        // Save both journal entries
        $detail->update([
            'payment_journal_entry_id' => $journalSalary->id,
           // 'pf_payment_journal_entry_id' => $journalPf?->id,  // nullable
        ]);

        return $journalSalary;
    }
    /**
     * Step 3: Bulk Payment Entry
     * সব selected employee একসাথে একটা Journal Entry
     *
     * Dr. Salary Payable (2300)   → Total Net
     * Dr. TDS Payable (2600)      → Total Tax
     *     Cr. Bank IBBL               → Total Net + Tax
     */


    private function salaryVoucherNo($year, $month): string
    {
        if ($year === null || $month === null) {
            throw new \Exception('Payroll year/month missing for voucher number generation.');
        }

        $prefix = 'PAY-SL-' . substr((string) $year, -2) . str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        $count = JournalEntry::where('voucher_no', 'like', $prefix . '-%')->count();

        return $prefix . '-' . ($count + 1);
    }

    public function createBulkPaymentEntry(
        PayrollMonth $payroll,
        array $detailIds,
        string $bankAccountCode = '1121'
    ): JournalEntry {
        $details = $payroll->payrollDetails()
            ->whereIn('id', $detailIds)
            ->with('employee')
            ->get();

        $totalNet        = round($details->sum('net_salary'), 2);
        $totalTax        = round($details->sum('income_tax'), 2);
        //$totalPfEmployee = round($details->sum('provident_fund_employee'), 2);
        //$totalPfEmployer = round($details->sum('provident_fund_employer'), 2);
        //$totalPf         = $totalPfEmployee + $totalPfEmployer;
        $count           = $details->count();

        // ==================== ENTRY A: SALARY + TAX ====================
        $lines = [
            // Dr. Salary Payable
            [
                'account_code' => '2300',
                'debit'        => $totalNet,
                'credit'       => 0,
                'remarks'      => "Salary Payment - {$payroll->month_label} ({$count} employees)",
            ],
        ];

        // Dr. TDS Payable
        if ($totalTax > 0) {
            $lines[] = [
                'account_code' => '2600',
                'debit'        => $totalTax,
                'credit'       => 0,
                'remarks'      => "TDS Payment - {$payroll->month_label}",
            ];
        }

        // Cr. Main Bank — Net + Tax ONLY
        $lines[] = [
            'account_code' => $bankAccountCode,   // 1121
            'debit'        => 0,
            'credit'       => $totalNet + $totalTax,
            'remarks'      => "IBBL-5635 Salary Payment - {$payroll->month_label}",
        ];

        $journalSalary = $this->journalService->createEntry(
            transactionType: 'payment',
            description: "Bulk Salary Payment - {$payroll->month_label}",
            lines: $lines,
            voucherNo: $this->salaryVoucherNo($payroll->year, $payroll->month),
            transactionDate: $payroll->payment_date
                ?? $details->first()->payment_date
                ?? now()->toDateString()
        );

        // ==================== ENTRY B: PF PAYMENT ====================
        // $journalPf = null;
        // if ($totalPf > 0) {
        //     $linesPf = [
        //         // Dr. Staff Welfare Payable
        //         [
        //             'account_code' => '2500',
        //             'debit'        => $totalPf,
        //             'credit'       => 0,
        //             'remarks'      => "Staff Welfare Payment - {$payroll->month_label} ({$count} employees)",
        //         ],
        //         // Cr. Staff Welfare Bank — PF আলাদা bank
        //         [
        //             'account_code' => '1122',         // Staff Welfare Bank
        //             'debit'        => 0,
        //             'credit'       => $totalPf,
        //             'remarks'      => "IBBL-3672 PF Payment - {$payroll->month_label}",
        //         ],
        //     ];

        //     $journalPf = $this->journalService->createEntry(
        //         transactionType: 'payment',
        //         description: "Bulk PF Payment - {$payroll->month_label}",
        //         lines: $linesPf,
        //         voucherNo: 'BULK-' . $payroll->year . str_pad($payroll->month, 2, '0', STR_PAD_LEFT) . '-PF-' . now()->format('His')
        //     );
        // }

        // Update all details with both journal entries
        $payroll->payrollDetails()
            ->whereIn('id', $detailIds)
            ->update([
                'payment_journal_entry_id' => $journalSalary->id,
                //'pf_payment_journal_entry_id' => $journalPf?->id,
            ]);

        return $journalSalary;  // Return salary entry as primary
    }
}
