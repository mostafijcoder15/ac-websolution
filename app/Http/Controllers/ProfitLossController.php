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

class ProfitLossController extends Controller
{
    public function index(Request $request)
    {
        try {
            // ===============================
            // 🔹 Date Handling
            // ===============================
            $fromDate = null;
            $toDate = null;

            if (!empty($request->from_date)) {
                try {
                    $fromDate = Carbon::createFromFormat('d-m-Y', trim($request->from_date))->format('Y-m-d');
                } catch (\Exception $e) {
                    $fromDate = null;
                }
            }

            if (!empty($request->to_date)) {
                try {
                    $toDate = Carbon::createFromFormat('d-m-Y', trim($request->to_date))->format('Y-m-d');
                } catch (\Exception $e) {
                    $toDate = null;
                }
            }

            // If no dates provided, default to current fiscal period
            if (!$fromDate && !$toDate) {
                $fromDate = Carbon::now()->startOfYear()->format('Y-m-d');
                $toDate = Carbon::now()->format('Y-m-d');
            }

            // ===============================
            // 🔹 Get Profit & Loss Data
            // ===============================
            $profitLoss = $this->getProfitLoss($fromDate, $toDate);

            // ===============================
            // 🔹 Calculate Totals
            // ===============================
            $totalIncome = collect($profitLoss['income'])->sum(fn($a) => abs($a['balance']));
            $totalExpense = collect($profitLoss['expense'])->sum(fn($a) => abs($a['balance']));

            $totals = [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_profit_loss' => $totalIncome - $totalExpense,
            ];

            // ===============================
            // 🔹 RETURN
            // ===============================
            return Inertia::render('accounts/reports/ProfitLoss', [
                'incomeAccounts' => $profitLoss['income'],
                'expenseAccounts' => $profitLoss['expense'],
                'totals' => $totals,
                'fromDate' => $fromDate,
                'toDate' => $toDate,
                'filters' => [
                    'from_date' => $request->from_date,
                    'to_date' => $request->to_date,
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Profit & Loss Error: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            return Inertia::render('accounts/reports/ProfitLoss', [
                'incomeAccounts' => [],
                'expenseAccounts' => [],
                'totals' => [
                    'total_income' => 0,
                    'total_expense' => 0,
                    'net_profit_loss' => 0,
                ],
                'fromDate' => null,
                'toDate' => null,
                'filters' => $request->only(['from_date', 'to_date']),
                'error' => 'Failed to load report: ' . $e->getMessage()
            ]);
        }
    }

    private function getProfitLoss($fromDate, $toDate)
    {
        // Get all income accounts (Revenue/Income)
        $incomeAccounts = ChartOfAccount::where('is_active', 1)
            ->where('account_type', 'Income')
            ->orderBy('account_code')
            ->get();

        // Get all expense accounts
        $expenseAccounts = ChartOfAccount::where('is_active', 1)
            ->where('account_type', 'Expense')
            ->orderBy('account_code')
            ->get();

        $incomeData = [];
        $expenseData = [];
        $totalIncome = 0;
        $totalExpense = 0;

        // Calculate income account balances
        foreach ($incomeAccounts as $account) {
            $balance = $this->calculateAccountBalance($account, $fromDate, $toDate);

            // Include account even if balance is zero (optional)
            // Only include if balance != 0 to keep report clean
            if ($balance != 0) {
                $incomeData[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->account_code,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'balance' => $balance,
                    'percentage' => 0,
                ];
                $totalIncome += $balance;
            }
        }

        // Calculate expense account balances
        foreach ($expenseAccounts as $account) {
            $balance = $this->calculateAccountBalance($account, $fromDate, $toDate);

            if ($balance != 0) {
                $expenseData[] = [
                    'account_id' => $account->id,
                    'account_code' => $account->account_code,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'balance' => $balance,
                    'percentage' => 0,
                ];
                $totalExpense += $balance;
            }
        }

        // Calculate percentages
        foreach ($incomeData as &$income) {
            $income['percentage'] = $totalIncome > 0 ? ($income['balance'] / $totalIncome) * 100 : 0;
        }

        // foreach ($expenseData as &$expense) {
        //     $expense['percentage'] = $totalIncome > 0 ? ($expense['balance'] / $totalIncome) * 100 : 0;
        // }

        foreach ($expenseData as &$expense) {
            $expense['percentage'] = $totalExpense > 0
                ? (abs($expense['balance']) / $totalExpense) * 100
                : 0;
        }

        return [
            'income' => $incomeData,
            'expense' => $expenseData,
        ];
    }

    private function calculateAccountBalance($account, $fromDate, $toDate)
    {
        // Get transactions for the period
        $query = JournalEntryDetail::where('account_id', $account->id)
            ->whereHas('journal', function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('transaction_date', [$fromDate, $toDate]);
            });

        $transactions = $query->get();

        // Calculate net change for the period
        $balance = 0;
        foreach ($transactions as $transaction) {
            if ($account->account_type == 'Income') {
                // Income: Credit increases, Debit decreases
                $balance += ($transaction->credit - $transaction->debit);
            } else {
                // Expense: Debit increases, Credit decreases
                $balance += ($transaction->debit - $transaction->credit);
            }
        }

        return $balance;
    }

    public function export(Request $request)
    {
        try {
            $fromDate = null;
            $toDate = null;

            if (!empty($request->from_date)) {
                try {
                    $fromDate = Carbon::createFromFormat('d-m-Y', trim($request->from_date))->format('Y-m-d');
                } catch (\Exception $e) {
                    $fromDate = null;
                }
            }

            if (!empty($request->to_date)) {
                try {
                    $toDate = Carbon::createFromFormat('d-m-Y', trim($request->to_date))->format('Y-m-d');
                } catch (\Exception $e) {
                    $toDate = null;
                }
            }

            $profitLoss = $this->getProfitLoss($fromDate, $toDate);

            $totals = [
                'total_income' => collect($profitLoss['income'])->sum('balance'),
                'total_expense' => collect($profitLoss['expense'])->sum('balance'),
                'net_profit_loss' => collect($profitLoss['income'])->sum('balance') - collect($profitLoss['expense'])->sum('balance'),
            ];

            return response()->json([
                'success' => true,
                'data' => $profitLoss,
                'totals' => $totals,
                'from_date' => $fromDate,
                'to_date' => $toDate
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
