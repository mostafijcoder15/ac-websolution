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

class ProfitLossController extends Controller
{
    private const DEFAULT_CHARITABLE_FUND_RATE = 5.0;
    private const DEFAULT_STAFF_BONUS_RATE = 5.0;
    //private const DEFAULT_GOVT_TAX_RATE = 27.0;

    public function index(Request $request)
    {
        try {
            $period = $this->resolvePeriod($request);
            $fromDate = $period['from'];
            $toDate = $period['to'];

            // ===============================
            // 🔹 Get Profit & Loss Data
            // ===============================
            $profitLoss = $this->getProfitLoss($fromDate, $toDate);
            $rates = $this->resolveAppropriationRates($request);

            // ===============================
            // 🔹 Calculate Totals
            // ===============================
            $totalIncome = collect($profitLoss['income'])->sum(fn($a) => abs($a['balance']));
            $totalExpense = collect($profitLoss['expense'])->sum(fn($a) => abs($a['balance']));
            $totals = $this->buildTotals($totalIncome, $totalExpense, $rates);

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
                    'from_date' => $period['from_display'],
                    'to_date' => $period['to_display'],
                    'charitable_fund_rate' => $rates['charitable_fund_rate'],
                    'staff_bonus_rate' => $rates['staff_bonus_rate'],
                   // 'govt_tax_rate' => $rates['govt_tax_rate'],
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Profit & Loss Error: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            return Inertia::render('accounts/reports/ProfitLoss', [
                'incomeAccounts' => [],
                'expenseAccounts' => [],
                'totals' => $this->buildTotals(0, 0, $this->resolveAppropriationRates($request)),
                'fromDate' => null,
                'toDate' => null,
                'filters' => $request->only(['from_date', 'to_date', 'charitable_fund_rate', 'staff_bonus_rate']),
                // 'filters' => $request->only(['from_date', 'to_date', 'charitable_fund_rate', 'staff_bonus_rate', 'govt_tax_rate']),
                'error' => 'Failed to load report: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Download the P&L report as PDF (filter-aware).
     */
    public function downloadPdf(Request $request)
    {
        $period = $this->resolvePeriod($request);
        $fromDate = $period['from'];
        $toDate = $period['to'];

        $profitLoss = $this->getProfitLoss($fromDate, $toDate);
        $rates = $this->resolveAppropriationRates($request);

        $totalIncome  = collect($profitLoss['income'])->sum(fn($a) => abs($a['balance']));
        $totalExpense = collect($profitLoss['expense'])->sum(fn($a) => abs($a['balance']));
        $totals = $this->buildTotals($totalIncome, $totalExpense, $rates);

        $pdf = Pdf::loadView('pdf.profit-loss', [
            'profitLoss'  => $profitLoss,
            'totals'      => $totals,
            'fromDate'    => $fromDate,
            'toDate'      => $toDate,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle'    => 'Period: ' . Carbon::parse($fromDate)->format('d M Y') . ' — ' . Carbon::parse($toDate)->format('d M Y'),
        ])->setPaper('a4', 'portrait');

        $filename = 'profit-loss-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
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
                if ($fromDate) {
                    $q->whereDate('transaction_date', '>=', $fromDate);
                }
                if ($toDate) {
                    $q->whereDate('transaction_date', '<=', $toDate);
                }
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

    /**
     * Build P&L totals including profit appropriations.
     * Charitable fund and staff bonus apply only when net result is a profit.
     */
    private function buildTotals(float $totalIncome, float $totalExpense, array $rates = []): array
    {
        $charitableRate = (float) ($rates['charitable_fund_rate'] ?? self::DEFAULT_CHARITABLE_FUND_RATE);
        $staffBonusRate = (float) ($rates['staff_bonus_rate'] ?? self::DEFAULT_STAFF_BONUS_RATE);
        // $govtTaxRate = (float) ($rates['govt_tax_rate'] ?? self::DEFAULT_GOVT_TAX_RATE);

        $netProfitLoss = $totalIncome - $totalExpense;
        $isProfit = $netProfitLoss > 0;

        $charitableFund = $isProfit
            ? round($netProfitLoss * ($charitableRate / 100), 2)
            : 0.0;
        $staffBonus = $isProfit
            ? round($netProfitLoss * ($staffBonusRate / 100), 2)
            : 0.0;
        $totalAppropriations = round($charitableFund + $staffBonus, 2);
        $profitAfterAppropriation = round($netProfitLoss - $totalAppropriations, 2);

        // $govtTax = ($isProfit && $profitAfterAppropriation > 0)
        //     ? round($profitAfterAppropriation * ($govtTaxRate / 100), 2)
        //     : 0.0;
        // $profitAfterTax = round($profitAfterAppropriation - $govtTax, 2);
        // $totalDeductions = round($govtTax + $totalAppropriations, 2);

        return [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_profit_loss' => $netProfitLoss,
            'is_profit' => $isProfit,
            // 'govt_tax_rate' => $govtTaxRate,
            // 'govt_tax' => $govtTax,
            // 'profit_after_tax' => $profitAfterTax,
            'charitable_fund_rate' => $charitableRate,
            'staff_bonus_rate' => $staffBonusRate,
            'charitable_fund' => $charitableFund,
            'staff_profit_bonus' => $staffBonus,
            'total_appropriations' => $totalAppropriations,
            // 'total_deductions' => $totalDeductions,
            'profit_after_appropriation' => $profitAfterAppropriation,
        ];
    }

    private function resolveAppropriationRates(Request $request): array
    {
        return [
            'charitable_fund_rate' => $this->normalizeRate(
                $request->input('charitable_fund_rate'),
                self::DEFAULT_CHARITABLE_FUND_RATE
            ),
            'staff_bonus_rate' => $this->normalizeRate(
                $request->input('staff_bonus_rate'),
                self::DEFAULT_STAFF_BONUS_RATE
            ),
            // 'govt_tax_rate' => $this->normalizeRate(
            //     $request->input('govt_tax_rate'),
            //     self::DEFAULT_GOVT_TAX_RATE
            // ),
        ];
    }

    private function normalizeRate(mixed $value, float $default): float
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (!is_numeric($value)) {
            return $default;
        }

        $rate = (float) $value;

        if ($rate < 0) {
            return 0.0;
        }

        if ($rate > 100) {
            return 100.0;
        }

        return round($rate, 2);
    }

    private function resolvePeriod(Request $request): array
    {
        $fromDate = $this->parseDate($request->input('from_date'));
        $toDate = $this->parseDate($request->input('to_date'));

        if (!$fromDate && !$toDate) {
            $fromDate = Carbon::now()->startOfYear()->format('Y-m-d');
            $toDate = Carbon::now()->format('Y-m-d');
        } elseif ($fromDate && !$toDate) {
            $toDate = Carbon::now()->format('Y-m-d');
            if ($fromDate > $toDate) {
                $toDate = $fromDate;
            }
        } elseif (!$fromDate && $toDate) {
            $fromDate = Carbon::parse($toDate)->startOfYear()->format('Y-m-d');
        }

        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'from_display' => Carbon::parse($fromDate)->format('d-m-Y'),
            'to_display' => Carbon::parse($toDate)->format('d-m-Y'),
        ];
    }

    private function parseDate(mixed $dateString): ?string
    {
        if ($dateString === null || $dateString === '') {
            return null;
        }

        $dateString = trim((string) $dateString);
        $formats = ['d-m-Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $dateString);
                if ($date && $date->format($format) === $dateString) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        try {
            return Carbon::parse($dateString)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function export(Request $request)
    {
        try {
            $period = $this->resolvePeriod($request);
            $fromDate = $period['from'];
            $toDate = $period['to'];

            $profitLoss = $this->getProfitLoss($fromDate, $toDate);
            $rates = $this->resolveAppropriationRates($request);

            $totalIncome = collect($profitLoss['income'])->sum(fn($a) => abs($a['balance']));
            $totalExpense = collect($profitLoss['expense'])->sum(fn($a) => abs($a['balance']));
            $totals = $this->buildTotals($totalIncome, $totalExpense, $rates);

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
