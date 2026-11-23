<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\ChartOfAccount;
use Inertia\Inertia;
use Inertia\Response;

class LedgerReportController extends Controller
{
    public function index(Request $request)
    {
        // ===============================
        // 🔹 Account Selection
        // ===============================
        $accountId = $request->account_id ?? ChartOfAccount::where('is_active', 1)->first()?->id;

        if (!$accountId) {
            return Inertia::render('accounts/reports/LedgerReport', [
                'accounts' => ChartOfAccount::where('is_active', 1)->get(),
                'ledger' => [],
                'opening_balance' => 0,
                'closing_balance' => 0,
                'account' => null,
                'filters' => $request->only(['account_id', 'from_date', 'to_date'])
            ]);
        }

        // ===============================
        // 🔹 SAFE DATE HANDLE - Support multiple formats
        // ===============================
        $fromDate = null;
        $toDate = null;

        // Handle from_date
        if (!empty($request->from_date)) {
            try {
                // Try to parse date in various formats
                $fromDate = $this->parseDate($request->from_date);
            } catch (\Exception $e) {
                $fromDate = null;
            }
        }

        // Handle to_date
        if (!empty($request->to_date)) {
            try {
                $toDate = $this->parseDate($request->to_date);
            } catch (\Exception $e) {
                $toDate = null;
            }
        }

        // Validate date range
        if ($fromDate && $toDate && $fromDate > $toDate) {
            return back()->with('error', 'From date cannot be greater than to date');
        }

        $account = ChartOfAccount::findOrFail($accountId);
        $accounts = ChartOfAccount::where('is_active', 1)->orderBy('account_code')->get();

        // ===============================
        // 🔹 Opening Balance Calculation (Fixed)
        // ===============================
        $openingBalance = $this->calculateOpeningBalance($account, $fromDate);

        // ===============================
        // 🔹 Transactions with proper ordering + strict date filtering
        // Filter is ALWAYS by journal.transaction_date (the accounting date),
        // not by created_at / payment_date / invoice_date columns.
        // ===============================
        $transactionsQuery = JournalEntryDetail::with(['journal' => function($q) {
            $q->orderBy('transaction_date', 'asc')
              ->orderBy('id', 'asc');
        }])
        ->where('account_id', $accountId);

        // Apply date filter for all combinations (from only, to only, both).
        // Use whereDate so DATE columns are compared inclusively regardless of DB driver.
        if ($fromDate && $toDate) {
            $transactionsQuery->whereHas('journal', function ($q) use ($fromDate, $toDate) {
                $q->whereDate('transaction_date', '>=', $fromDate)
                  ->whereDate('transaction_date', '<=', $toDate);
            });
        } elseif ($fromDate && !$toDate) {
            $transactionsQuery->whereHas('journal', function ($q) use ($fromDate) {
                $q->whereDate('transaction_date', '>=', $fromDate);
            });
        } elseif (!$fromDate && $toDate) {
            $transactionsQuery->whereHas('journal', function ($q) use ($toDate) {
                $q->whereDate('transaction_date', '<=', $toDate);
            });
        }

        // $transactions = $transactionsQuery->get();

        $transactions = $transactionsQuery->get()
            ->sortBy(function ($item) {
                return $item->journal->transaction_date . '-' . str_pad($item->journal->id, 10, '0', STR_PAD_LEFT);
            })
            ->values();

        // ===============================
        // 🔹 Calculate Running Balance (Fixed with account type logic)
        // ===============================
        $runningBalance = $openingBalance;
        $ledger = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($transactions as $item) {
            // Determine the effect on balance based on account type
            $debitEffect = $item->debit;
            $creditEffect = $item->credit;

            // For Liability, Equity, Income accounts: Credit increases balance
            if (in_array($account->account_type, ['Liability', 'Equity', 'Income'])) {
                $balanceChange = $item->credit - $item->debit;
            }
            // For Asset and Expense accounts: Debit increases balance
            else {
                $balanceChange = $item->debit - $item->credit;
            }

            $runningBalance += $balanceChange;

            // Accumulate totals for summary
            $totalDebit += $item->debit;
            $totalCredit += $item->credit;

            $txDate = Carbon::parse($item->journal->transaction_date);

            $ledger[] = [
                'date' => $item->journal->transaction_date,
                'voucher_no' => $item->journal->voucher_no,
                'type' => $item->journal->transaction_type,
                'description' => $item->journal->description,
                'debit' => $item->debit,
                'credit' => $item->credit,
                'balance' => $runningBalance,
                'remarks' => $item->remarks,
                'month_key' => $txDate->format('Y-m'),      // e.g. 2026-03
                'month_label' => $txDate->format('F Y'),
            ];
        }

        // ===============================
        // 🔹 Calculate Closing Balance
        // ===============================
        $closingBalance = $runningBalance;

        // ===============================
        // 🔹 Calculate period totals
        // ===============================
        $summary = [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'total_transactions' => count($ledger),
            'net_change' => $totalDebit - $totalCredit,
        ];

        // ===============================
        // 🔹 RETURN
        // ===============================
        return Inertia::render('accounts/reports/LedgerReport', [
            'account' => $account,
            'accounts' => $accounts,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'ledger' => $ledger,
            'summary' => $summary,
            'filters' => [
                'account_id' => $accountId,
                'from_date' => $request->from_date,
                'to_date' => $request->to_date,
            ]
        ]);
    }

    /**
     * Download ledger report as PDF.
     */
    public function downloadPdf(Request $request)
    {
        $accountId = $request->account_id ?? ChartOfAccount::where('is_active', 1)->first()?->id;
        if (!$accountId) {
            abort(404, 'No account available.');
        }

        $fromDate = $request->from_date ? $this->parseDate($request->from_date) : null;
        $toDate   = $request->to_date   ? $this->parseDate($request->to_date)   : null;

        $account  = ChartOfAccount::findOrFail($accountId);
        $accounts = ChartOfAccount::where('is_active', 1)->orderBy('account_code')->get();

        $openingBalance = $this->calculateOpeningBalance($account, $fromDate);

        $transactions = JournalEntryDetail::with('journal')
            ->where('account_id', $accountId)
            ->when($fromDate && $toDate, fn($q) => $q->whereHas('journal',
                fn($sub) => $sub->whereDate('transaction_date', '>=', $fromDate)
                                ->whereDate('transaction_date', '<=', $toDate))
            )
            ->when($fromDate && !$toDate, fn($q) => $q->whereHas('journal',
                fn($sub) => $sub->whereDate('transaction_date', '>=', $fromDate))
            )
            ->when(!$fromDate && $toDate, fn($q) => $q->whereHas('journal',
                fn($sub) => $sub->whereDate('transaction_date', '<=', $toDate))
            )
            ->get()
            ->sortBy(fn($item) => $item->journal->transaction_date . '-' . str_pad($item->journal->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $runningBalance = $openingBalance;
        $ledger = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($transactions as $item) {
            $balanceChange = in_array($account->account_type, ['Liability', 'Equity', 'Income'])
                ? ($item->credit - $item->debit)
                : ($item->debit - $item->credit);

            $runningBalance += $balanceChange;
            $totalDebit += $item->debit;
            $totalCredit += $item->credit;

            $txDate = Carbon::parse($item->journal->transaction_date);

            $ledger[] = [
                'date' => $item->journal->transaction_date,
                'voucher_no' => $item->journal->voucher_no,
                'type' => $item->journal->transaction_type,
                'description' => $item->journal->description,
                'debit' => $item->debit,
                'credit' => $item->credit,
                'balance' => $runningBalance,
                'remarks' => $item->remarks,
                'month_key' => $txDate->format('Y-m'),
                'month_label' => $txDate->format('F Y'),
            ];
        }

        $closingBalance = $runningBalance;

        $summary = [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'total_transactions' => count($ledger),
            'net_change' => $totalDebit - $totalCredit,
        ];

        $pdf = Pdf::loadView('pdf.ledger-report', [
            'account' => $account,
            'accounts' => $accounts,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'ledger' => $ledger,
            'summary' => $summary,
            'filters' => [
                'account_id' => $accountId,
                'from_date' => $request->from_date,
                'to_date' => $request->to_date,
            ],
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle' => $this->buildFilterSubtitle([
                'account' => $account->account_name,
                'from_date' => $request->from_date,
                'to_date' => $request->to_date,
            ]),
        ])->setPaper('a4', 'landscape');

        $filename = 'ledger-' . str_replace(' ', '-', $account->account_name) . '-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];
        if (!empty($filters['account']))  $parts[] = 'Account: ' . $filters['account'];
        if (!empty($filters['from_date'])) $parts[] = 'From: ' . $filters['from_date'];
        if (!empty($filters['to_date']))   $parts[] = 'To: ' . $filters['to_date'];
        return $parts ? implode(' | ', $parts) : 'All Records';
    }

    /**
     * Parse date from various formats
     */
    private function parseDate($dateString)
    {
        $dateString = trim((string) $dateString);

        // Strict match first — prevents 'd-m-Y' being mis-read as 'm/d/Y' and vice versa.
        // e.g. 12-01-2026 must be 12 Jan (d-m-Y), not Dec 01.
        $formats = ['d-m-Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'];

        foreach ($formats as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $dateString);
                // Strict round-trip check: overflow like 31-02-2026 or wrong format won't match
                if ($dt && $dt->format($format) === $dateString) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        // Last resort: natural parsing (e.g. "12 Jan 2026")
        try {
            return Carbon::parse($dateString)->format('Y-m-d');
        } catch (\Exception $e) {
            throw new \Exception("Invalid date format: $dateString");
        }
    }

    /**
     * Calculate opening balance considering account type
     */

    private function calculateOpeningBalance($account, $fromDate)
    {
        // 🔹 Step 1: Base Opening (Chart of Accounts)
        $balance = $account->opening_balance ?? 0;

        // 🔹 Step 2: যদি fromDate না থাকে → শুধু opening_balance return
        if (!$fromDate) {
            return $balance;
        }

        // 🔹 Step 3: Only previous transactions (before fromDate)
        $transactions = JournalEntryDetail::where('account_id', $account->id)
            ->whereHas('journal', function ($q) use ($fromDate) {
                $q->whereDate('transaction_date', '<', $fromDate);
            })
            ->get();

        // 🔹 Step 4: Apply accounting logic
        foreach ($transactions as $transaction) {

            // Asset & Expense → Debit increases
            if (in_array($account->account_type, ['Asset', 'Expense'])) {
                $balance += ($transaction->debit - $transaction->credit);
            }

            // Liability, Equity, Income → Credit increases
            else {
                $balance += ($transaction->credit - $transaction->debit);
            }
        }

        return $balance;
    }
    // private function calculateOpeningBalance($account, $fromDate)
    // {
    //     $query = JournalEntryDetail::where('account_id', $account->id);

    //     // If fromDate exists, get transactions before this date
    //     if ($fromDate) {
    //         $query->whereHas('journal', function ($q) use ($fromDate) {
    //             $q->whereDate('transaction_date', '<', $fromDate);
    //         });
    //     }

    //     $transactions = $query->get();

    //     // Start with initial opening balance from chart_of_accounts
    //     $balance = $account->opening_balance;

    //     // Add all previous transactions
    //     foreach ($transactions as $transaction) {
    //         // For Asset & Expense accounts: Debit increases, Credit decreases
    //         if (in_array($account->account_type, ['Asset', 'Expense'])) {
    //             $balance += ($transaction->debit - $transaction->credit);
    //         }
    //         // For Liability, Equity, Income: Credit increases, Debit decreases
    //         else {
    //             $balance += ($transaction->credit - $transaction->debit);
    //         }
    //     }

    //     return $balance;
    // }
}
