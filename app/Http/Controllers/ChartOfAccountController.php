<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ChartOfAccount;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class ChartOfAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $accounts = ChartOfAccount::with('parent:id,account_name')
            ->select(
                'id',
                'account_code',
                'account_name',
                'account_type',
                'account_category',
                'parent_id',
                'level',
                'opening_balance',
                'is_active'
            )

            ->when($request->filled('account_code'), function ($q) use ($request) {
                $q->where('account_code', 'like', '%' . $request->account_code . '%');
            })

            ->when($request->filled('account_name'), function ($q) use ($request) {
                $q->where('account_name', 'like', '%' . $request->account_name . '%');
            })

            ->when($request->filled('account_type'), function ($q) use ($request) {
                $q->where('account_type', $request->account_type);
            })

            ->when($request->filled('account_category'), function ($q) use ($request) {
                $q->where('account_category', $request->account_category);
            })

            ->when($request->filled('parent_id'), function ($q) use ($request) {
                $q->where('parent_id', $request->parent_id);
            })

            ->when($request->status !== null && $request->status !== '', function ($q) use ($request) {
                $q->where('is_active', $request->status);
            })

            ->orderBy('account_code')
            ->paginate(40)
            ->withQueryString();

        $parents = ChartOfAccount::select(
                'id',
                'account_name as name',
                'parent_id'
            )
            ->orderBy('account_code')
            ->get();

        return Inertia::render('accounts/coa/ChartOfAccountList', [
            'accounts' => $accounts,
            'parents' => $parents,
            'filters' => $request->only([
                'account_code',
                'account_name',
                'account_type',
                'account_category',
                'parent_id',
                'status',
            ]),
        ]);
    }
    // public function index2()
    // {
    //     $accounts = ChartOfAccount::with('parent:id,account_name')
    //         ->select(
    //             'id',
    //             'account_code',
    //             'account_name',
    //             'account_type',
    //             'account_category',
    //             'parent_id',
    //             'level',
    //             'opening_balance',
    //             'is_active'
    //         )
    //         ->orderBy('account_code')
    //         ->paginate(40);

    //     $parents = ChartOfAccount::select(
    //             'id',
    //             'account_name as name',
    //             'parent_id'
    //         )
    //         ->orderBy('account_code')
    //         ->get();

    //     return Inertia::render('accounts/coa/ChartOfAccountList', [
    //         'accounts' => $accounts,
    //         'parents' => $parents
    //     ]);
    // }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */

    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'account_code'   => 'required|unique:chart_of_accounts,account_code',
    //         'account_name'   => 'required|string|max:150',
    //         'account_type'   => 'required|in:Asset,Liability,Equity,Income,Expense',
    //         'account_category' => 'nullable|in:Revenue,COGS,Operating Expense,Other',
    //         'parent_id'      => 'nullable|exists:chart_of_accounts,id',
    //         'opening_balance'=> 'nullable|numeric|min:0',
    //         'is_active'      => 'required|boolean',
    //     ]);

    //     // Find parent account (if any)
    //     $parent = null;
    //     $level = 1;

    //     if ($request->parent_id) {
    //         $parent = ChartOfAccount::find($request->parent_id);

    //         $level = $parent->level + 1;

    //         // Inherit type & category from parent
    //         $request->merge([
    //             'account_type' => $parent->account_type,
    //             'account_category' => $parent->account_category
    //         ]);
    //     }

    //     ChartOfAccount::create([
    //         'account_code'    => $request->account_code,
    //         'account_name'    => $request->account_name,
    //         'account_type'    => $request->account_type,
    //         'account_category'=> $request->account_category,
    //         'parent_id'       => $request->parent_id,
    //         'level'           => $level,
    //         'opening_balance' => $request->opening_balance ?? 0,
    //         'current_balance' => $request->opening_balance ?? 0,
    //         'is_active'       => $request->is_active,
    //     ]);

    //     return redirect()->back()->with('success', 'Account created successfully');
    // }

    public function store(Request $request)
    {
        try {

            // ===============================
            // 🔹 Step 1: Validation FIRST
            // ===============================
            $validated = $request->validate([
                'account_code'   => 'required|unique:chart_of_accounts,account_code',
                'account_name'   => 'required|string|max:150',
                'account_type'   => 'required|in:Asset,Liability,Equity,Income,Expense',
                'account_category'=> 'required|in:Revenue,COGS,Operating Expense,Other',
                'parent_id'      => 'nullable|exists:chart_of_accounts,id',
                'opening_balance'=> 'nullable|numeric|min:0',
                'is_active'      => 'required|boolean',
            ]);

            // ===============================
            // 🔹 Step 2: Parent handling AFTER validation
            // ===============================
            $parent = null;
            $level = 1;

            if (!empty($validated['parent_id'])) {

                $parent = ChartOfAccount::select('id','account_type','account_category','level')
                    ->find($validated['parent_id']);

                if (!$parent) {
                    return back()->withErrors([
                        'parent_id' => 'Invalid parent account selected'
                    ]);
                }

                $level = $parent->level + 1;

                // Optional strict rule (only if you want inheritance)
                // Uncomment ONLY if you want forced inheritance

                $validated['account_type'] = $parent->account_type;
                $validated['account_category'] = $parent->account_category;

            }

            // ===============================
            // 🔹 Step 3: Business Rules
            // ===============================
            $rules = [
                'Income'  => ['Revenue'],
                'Expense' => ['COGS', 'Operating Expense'],
            ];

            if (isset($rules[$validated['account_type']]) &&
                !in_array($validated['account_category'], $rules[$validated['account_type']])) {

                return back()->withErrors([
                    'account_category' => 'Invalid category for selected account type'
                ]);
            }

            // ===============================
            // 🔹 Step 4: Save
            // ===============================
            ChartOfAccount::create([
                'account_code'    => $validated['account_code'],
                'account_name'    => $validated['account_name'],
                'account_type'    => $validated['account_type'],
                'account_category'=> $validated['account_category'],
                'parent_id'       => $validated['parent_id'],
                'level'           => $level,
                'opening_balance' => $validated['opening_balance'] ?? 0,
                'current_balance' => $validated['opening_balance'] ?? 0,
                'is_active'       => $validated['is_active'],
            ]);

            return redirect()->back()->with('success', 'Account created successfully');

        } catch (\Exception $e) {

            \Log::error($e);

            return back()->withErrors([
                'error' => 'Something went wrong. Please try again.'
            ]);
        }
    }





    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, string $id)
    // {
    //     $account = ChartOfAccount::findOrFail($id);

    //     $request->validate([
    //         'account_code'   => 'required|unique:chart_of_accounts,account_code,' . $account->id,
    //         'account_name'   => 'required|string|max:150',
    //         'account_type'   => 'required|in:Asset,Liability,Equity,Income,Expense',
    //         'parent_id'      => 'nullable|exists:chart_of_accounts,id|not_in:' . $account->id,
    //         'opening_balance'=> 'nullable|numeric|min:0',
    //         'is_active'      => 'required|boolean',
    //     ]);

    //     $parent = null;
    //     $level = 1;
    //     $accountType = $request->account_type;

    //     // If parent changed
    //     if ($request->parent_id) {
    //         $parent = ChartOfAccount::find($request->parent_id);

    //         // Prevent circular hierarchy
    //         if ($this->isChildOf($parent->id, $account->id)) {
    //             return back()->withErrors(['parent_id' => 'Invalid parent selection']);
    //         }

    //         $level = $parent->level + 1;

    //         // Child must inherit parent type
    //         $accountType = $parent->account_type;
    //     }

    //     $account->update([
    //         'account_code'    => $request->account_code,
    //         'account_name'    => $request->account_name,
    //         'account_type'    => $accountType,
    //         'parent_id'       => $request->parent_id,
    //         'level'           => $level,
    //         'opening_balance' => $request->opening_balance ?? 0,
    //         'current_balance' => $request->opening_balance ?? 0,
    //         'is_active'       => $request->is_active,
    //     ]);

    //     return redirect()->back()->with('success', 'Account updated successfully');
    // }

    public function update(Request $request, string $id)
    {
        $account = ChartOfAccount::findOrFail($id);

        // ===============================
        // 🔹 Validation
        // ===============================
        $validated = $request->validate([
            'account_code'   => 'required|unique:chart_of_accounts,account_code,' . $account->id,
            'account_name'   => 'required|string|max:150',
            'account_type'   => 'required|in:Asset,Liability,Equity,Income,Expense',
            'account_category' => 'nullable|in:Revenue,COGS,Operating Expense,Other',
            'parent_id'      => 'nullable|exists:chart_of_accounts,id|not_in:' . $account->id,
            'opening_balance'=> 'nullable|numeric|min:0',
            'is_active'      => 'required|boolean',
        ]);

        $parent = null;
        $level = 1;
        $accountType = $request->account_type;
        $accountCategory = $request->account_category;

        // ===============================
        // 🔹 Parent handling
        // ===============================
        if ($request->parent_id) {
            $parent = ChartOfAccount::find($request->parent_id);

            if (!$parent) {
                return back()->withErrors([
                    'parent_id' => 'Invalid parent account selected'
                ]);
            }

            // Prevent circular hierarchy
            if ($this->isChildOf($parent->id, $account->id)) {
                return back()->withErrors([
                    'parent_id' => 'Invalid parent selection (circular reference)'
                ]);
            }

            $level = $parent->level + 1;

            // Inherit from parent
            $accountType = $parent->account_type;
            $accountCategory = $parent->account_category;
        }



        // ===============================
        // 🔹 Business Rules
        // ===============================
        $rules = [
            'Income'  => ['Revenue'],
            'Expense' => ['COGS', 'Operating Expense'],
        ];

        if (isset($rules[$accountType]) &&
            !in_array($accountCategory, $rules[$accountType])) {

            return back()->withErrors([
                'account_category' => 'Invalid category for selected account type'
            ]);
        }

        // ===============================
        // 🔹 Update Account
        // ===============================
        $account->update([
            'account_code'    => $validated['account_code'],
            'account_name'    => $validated['account_name'],
            'account_type'    => $accountType,
            'account_category'=> $accountCategory,
            'parent_id'       => $request->parent_id,
            'level'           => $level,
            'opening_balance' => $validated['opening_balance'] ?? 0,
            'current_balance' => $validated['opening_balance'] ?? 0,
            'is_active'       => $validated['is_active'],
        ]);

        return redirect()->back()->with('success', 'Account updated successfully');
    }

    private function isChildOf($parentId, $accountId)
    {
        $children = ChartOfAccount::where('parent_id', $accountId)->pluck('id');

        if ($children->contains($parentId)) {
            return true;
        }

        foreach ($children as $child) {
            if ($this->isChildOf($parentId, $child)) {
                return true;
            }
        }

        return false;
    }


    public function toggleStatus($id)
    {
        $account = ChartOfAccount::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $account->is_active = $account->is_active == 1 ? 0 : 1;
        $account->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $account = ChartOfAccount::find($id);

        $account->delete();

        return to_route('chart_of_accounts');
    }
}
