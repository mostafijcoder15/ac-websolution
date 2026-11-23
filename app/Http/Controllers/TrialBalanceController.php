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

class TrialBalanceController extends Controller
{
    public function index(Request $request){
        try {

            $asAtDate = null;

            if (!empty($request->as_at_date)) {
                try {
                    $asAtDate = Carbon::createFromFormat('d-m-Y', trim($request->as_at_date))->format('Y-m-d');
                } catch (\Exception $e) {
                    $asAtDate = null;
                }
            }

            // ===============================
            //  Account Type Filter
            // ===============================
            $accountType = $request->account_type;

            // ===============================
            //  Get Trial Balance Data
            // ===============================
            $trialBalance = $this->getTrialBalance($asAtDate, $accountType);

            // ===============================
            //  Calculate Totals
            // ===============================
            $totals = [
                'total_debit' => collect($trialBalance)->sum('debit'),
                'total_credit' => collect($trialBalance)->sum('credit'),
                'total_accounts' => count($trialBalance),
                'difference' => collect($trialBalance)->sum('debit') - collect($trialBalance)->sum('credit')
            ];

            // ===============================
            //  Get Account Types for Filter
            // ===============================
            $accountTypes = ChartOfAccount::where('is_active', 1)
                ->select('account_type')
                ->distinct()
                ->pluck('account_type')
                ->toArray();

            // ===============================
            //  RETURN
            // ===============================
            return Inertia::render('accounts/reports/TrialBalance', [
                'trialBalance' => $trialBalance,
                'totals' => $totals,
                'asAtDate' => $asAtDate,
                'accountTypes' => $accountTypes,
                'filters' => [
                    'as_at_date' => $request->as_at_date,
                    'account_type' => $request->account_type,
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Trial Balance Error: ' . $e->getMessage());

            return Inertia::render('accounts/reports/TrialBalance', [
                'trialBalance' => [],
                'totals' => [
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'total_accounts' => 0,
                    'difference' => 0
                ],
                'asAtDate' => null,
                'accountTypes' => [],
                'filters' => $request->only(['as_at_date', 'account_type']),
                'error' => 'Failed to load trial balance: ' . $e->getMessage()
            ]);
        }

    }

    /** Download Trial Balance as PDF */
    public function downloadPdf(Request $request)
    {
        $asAtDate = null;
        if (!empty($request->as_at_date)) {
            try {
                $asAtDate = Carbon::createFromFormat('d-m-Y', trim($request->as_at_date))->format('Y-m-d');
            } catch (\Exception $e) { $asAtDate = null; }
        }

        $accountType  = $request->account_type;
        $trialBalance = $this->getTrialBalance($asAtDate, $accountType);

        $totals = [
            'total_debit'    => collect($trialBalance)->sum('debit'),
            'total_credit'   => collect($trialBalance)->sum('credit'),
            'total_accounts' => count($trialBalance),
            'difference'     => collect($trialBalance)->sum('debit') - collect($trialBalance)->sum('credit'),
        ];

        $filters = [];
        if ($asAtDate)    $filters['as_at_date']  = Carbon::parse($asAtDate)->format('d M Y');
        if ($accountType) $filters['account_type'] = $accountType;

        $subtitle = count($filters)
            ? implode(' | ', array_map(fn($k,$v) => ucfirst(str_replace('_',' ',$k)).': '.$v, array_keys($filters), array_values($filters)))
            : 'All Accounts';

        $pdf = Pdf::loadView('pdf.trial-balance', [
            'trialBalance' => $trialBalance,
            'totals'       => $totals,
            'asAtLabel'    => $asAtDate ? 'As at ' . Carbon::parse($asAtDate)->format('d M Y') : 'All Time',
            'generatedAt'  => now()->format('d M Y, h:i A'),
            'subtitle'     => $subtitle,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('trial-balance-' . now()->format('Ymd-His') . '.pdf');
    }


    private function getAccountPath($account, $allAccounts)
    {
        $path = [];
        $current = $account;

        while ($current) {
            array_unshift($path, $current->account_name);

            if (!$current->parent_id) break;

            $current = $allAccounts->firstWhere('id', $current->parent_id);
        }

        return implode(' → ', $path);
    }


    private function getTrialBalance($asAtDate = null, $accountType = null)
    {
        // Get all active accounts
        $query = ChartOfAccount::where('is_active', 1);

        if ($accountType) {
            $query->where('account_type', $accountType);
        }

        $accounts = $query->orderBy('account_code')->get();

        $trialBalance = [];

        foreach ($accounts as $account) {
            // Calculate balance for each account
            $balance = $this->calculateAccountBalance($account, $asAtDate);

            // Only include accounts with non-zero balance or if we want to show all
            if ($balance != 0) {
                $debit = 0;
                $credit = 0;

                // Determine debit/credit based on account type and balance sign
                if (in_array($account->account_type, ['Asset', 'Expense'])) {
                    // Asset & Expense: Positive balance = Debit
                    if ($balance > 0) {
                        $debit = abs($balance);
                        $credit = 0;
                    } else {
                        $debit = 0;
                        $credit = abs($balance);
                    }
                } else {
                    // Liability, Equity, Income: Positive balance = Credit
                    if ($balance > 0) {
                        $debit = 0;
                        $credit = abs($balance);
                    } else {
                        $debit = abs($balance);
                        $credit = 0;
                    }
                }

                $trialBalance[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->account_code,
                    'account_name' => $account->account_name,
                    // 'account_name' => $this->getAccountPath($account, $accounts),
                    'account_type' => $account->account_type,
                    'opening_balance' => (float) $account->opening_balance,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $balance,
                    'level' => $account->level,
                    'parent_id' => $account->parent_id,
                ];
            }
        }

        return $trialBalance;
    }


    private function calculateAccountBalance($account, $asAtDate = null)
    {
        // Start with opening balance
        $balance = (float) $account->opening_balance;

        // Get all transactions for this account
        $query = JournalEntryDetail::where('account_id', $account->id);

        // Apply date filter if provided
        if ($asAtDate) {
            $query->whereHas('journal', function ($q) use ($asAtDate) {
                $q->whereDate('transaction_date', '<=', $asAtDate);
            });
        }

        $transactions = $query->get();

        // Calculate net change from transactions
        foreach ($transactions as $transaction) {
            if (in_array($account->account_type, ['Asset', 'Expense'])) {
                // Asset & Expense: Debit increases, Credit decreases
                $balance += ($transaction->debit - $transaction->credit);
            } else {
                // Liability, Equity, Income: Credit increases, Debit decreases
                $balance += ($transaction->credit - $transaction->debit);
            }
        }

        return $balance;
    }
}
