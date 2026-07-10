<?php

namespace App\Http\Controllers;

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
        // 🔹 Transactions with proper ordering
        // ===============================
        $transactionsQuery = JournalEntryDetail::with(['journal' => function($q) {
            $q->orderBy('transaction_date', 'asc')
              ->orderBy('id', 'asc');
        }])
        ->where('account_id', $accountId);

        // Apply date filter only when both dates exist
        if ($fromDate && $toDate) {
            $transactionsQuery->whereHas('journal', function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('transaction_date', [$fromDate, $toDate]);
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
     * Parse date from various formats
     */
    private function parseDate($dateString)
    {
        $dateString = trim($dateString);

        // Try different date formats
        $formats = ['d-m-Y', 'Y-m-d', 'm/d/Y', 'd/m/Y'];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $dateString)->format('Y-m-d');
            } catch (\Exception $e) {
                continue;
            }
        }

        // Try Carbon's natural parsing as last resort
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
