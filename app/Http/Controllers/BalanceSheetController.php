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

class BalanceSheetController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'as_of_date' => 'nullable|date',
            'account_type' => 'nullable|string',
            'show_zero_balance' => 'nullable|boolean',
            'level' => 'nullable|integer|min:1|max:10',
        ]);

        $asOfDate = $filters['as_of_date'] ?? now()->endOfDay();

        $balanceSheet = $this->generateBalanceSheet($asOfDate, $filters);

      
        $summary = $this->getSummary($balanceSheet);

        return inertia('accounts/reports/BalanceSheet', [
            'balanceSheet' => $balanceSheet,
            'summary' => $summary,
            'filters' => $filters,
        ]);
    }

    private function generateBalanceSheet($asOfDate, $filters = [])
    {
        // Get accounts
        $accounts = ChartOfAccount::where('is_active', 1)
            ->when($filters['account_type'] ?? null, fn($q, $type) => $q->where('account_type', $type))
            ->when($filters['level'] ?? null, fn($q, $level) => $q->where('level', '<=', $level))
            ->get();

        // Get balances (optimized)
        $balances = JournalEntryDetail::select(
                'account_id',
                DB::raw('SUM(debit) as total_debit'),
                DB::raw('SUM(credit) as total_credit')
            )
            ->whereHas('journal', function($query) use ($asOfDate) {
                $query->where('transaction_date', '<=', $asOfDate);
            })
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        // Attach calculated balance
        foreach ($accounts as $account) {
            $bal = $balances->get($account->id);

            $account->calculated_balance = $this->calculateAccountBalance(
                $account->account_type,
                $bal->total_debit ?? 0,
                $bal->total_credit ?? 0,
                $account->opening_balance
            );
        }

        return [
            'assets' => $this->buildHierarchy($accounts->where('account_type', 'Asset')->whereNull('parent_id'), $accounts, $filters),
            'liabilities' => $this->buildHierarchy($accounts->where('account_type', 'Liability')->whereNull('parent_id'), $accounts, $filters),
            'equity' => $this->buildHierarchy($accounts->where('account_type', 'Equity')->whereNull('parent_id'), $accounts, $filters),
        ];
    }

    private function buildHierarchy($parents, $all, $filters)
    {
        $data = [];

        foreach ($parents as $parent) {

            $children = $all->filter(function ($item) use ($parent) {
                return (int) $item->parent_id === (int) $parent->id;
            });

            $childTree = $this->buildHierarchy($children, $all, $filters);

            // ✅ IMPORTANT: if no children, use own balance
            $balance = count($childTree)
                ? collect($childTree)->sum('balance')
                : $parent->calculated_balance;

            // Skip zero
            if (!($filters['show_zero_balance'] ?? false) && $balance == 0 && empty($childTree)) {
                continue;
            }

            $data[] = [
                'id' => $parent->id,
                'account_name' => $parent->account_name,
                'account_code' => $parent->account_code,
                'account_type' => $parent->account_type,
                'balance' => round($balance, 2),
                'children' => $childTree, // ✅ ALWAYS SEND
                'has_children' => count($childTree) > 0,
            ];
        }

        return $data;
    }

    // private function buildHierarchy($parents, $all, $filters)
    // {
    //     $data = [];

    //     foreach ($parents as $parent) {

    //         $children = $all->where('parent_id', $parent->id);

    //         if ($children->count()) {
    //             $childTree = $this->buildHierarchy($children, $all, $filters);
    //             $balance = collect($childTree)->sum('balance');
    //         } else {
    //             $childTree = [];
    //             $balance = $parent->calculated_balance;
    //         }

    //         if (!($filters['show_zero_balance'] ?? false) && $balance == 0 && empty($childTree)) {
    //             continue;
    //         }

    //         $data[] = [
    //             'id' => $parent->id,
    //             'account_name' => $parent->account_name,
    //             'account_code' => $parent->account_code,
    //             'account_type' => $parent->account_type,
    //             'balance' => round($balance, 2),
    //             'children' => $childTree,
    //             'has_children' => count($childTree) > 0,
    //         ];
    //     }

    //     return $data;
    // }

    private function calculateAccountBalance($type, $debit, $credit, $opening)
    {
        if (in_array($type, ['Asset', 'Expense'])) {
            return $opening + ($debit - $credit);
        }

        return $opening + ($credit - $debit);
    }

    private function getSummary($bs)
    {
        $assets = $this->sumTree($bs['assets']);
        $liabilities = $this->sumTree($bs['liabilities']);
        $equity = $this->sumTree($bs['equity']);

        return [
            'total_assets' => $assets,
            'total_liabilities' => $liabilities,
            'total_equity' => $equity,
            'total_liabilities_equity' => $liabilities + $equity,
            'difference' => $assets - ($liabilities + $equity),
            'is_balanced' => abs($assets - ($liabilities + $equity)) < 0.01,
        ];
    }

    private function sumTree($items)
    {
        return collect($items)->sum('balance');
    }
}
