<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bank;
use App\Models\MicrofinanceInstitute;
use App\Models\Loan;
use App\Models\Investor;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class LoanController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $query = Loan::with(['bank', 'nbfi', 'investor']);

        // Filter by loan type
        // Category filter
        if ($request->filled('category')) {
            $query->where('loan_category', $request->category);
        }

        //  Bank filter
        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->bank_id);
        }

        // Microfinance (NBFI)
        if ($request->filled('nbfi_id')) {
            $query->where('nbfi_id', $request->nbfi_id);
        }

        //  Investor (personal / interest free)
        if ($request->filled('investor_id')) {
            $query->where('investor_id', $request->investor_id);
        }

        //  Working Capital Investor
        if ($request->filled('w_investor_id')) {
            $query->where('investor_id', $request->w_investor_id);
        }

        $loanData = $query->orderBy('id', 'DESC')->paginate(40)->withQueryString();

        $banks = Bank::select('id','bank_name')
            ->where('bank_type', 'bank')
            ->where('status', 1)
            ->orderBy('bank_name', 'ASC')
            ->get();

        $microfinance = MicrofinanceInstitute::select('id','name')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get();

        $investors = Investor::select('id','name','type')
            ->where('type', 'investor')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get();

        $working_capital_investors = Investor::select('id','name','type')
            ->where('type', 'working_capital')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get();

        return Inertia::render('Loan/LoanList', [
            'loanData' => $loanData,
            'banks' => $banks,
            'microfinance' => $microfinance,
            'investors' => $investors,
            'working_capital_investors' => $working_capital_investors,

            'filters' => $request->only([
                'category',
                'bank_id',
                'nbfi_id',
                'investor_id',
                'w_investor_id'
            ])
        ]);
    }



    /**
     * Show the form for creating a new resource.
     */


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->loanRules());

        /* ✅ Clean Data */
        $validated = $this->cleanLoanData($validated);

        Loan::create($validated);

        return redirect()->back()->with('success', 'Loan created successfully!');
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $loan = Loan::findOrFail($id);

        $validated = $request->validate($this->loanRules());

        /* ✅ Same Clean Logic */
        $validated = $this->cleanLoanData($validated);

        $loan->update($validated);

        return redirect()->back()->with('success', 'Loan updated successfully!');
    }


    public function loanSetupStatus($id)
    {
        $loan = Loan::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $loan->status = $loan->status == 1 ? 0 : 1;
        $loan->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $loan = Loan::findOrFail($id);

        // Example: check repayment exists
        // if ($loan->repayments()->exists()) {
        //     return back()->with('error', 'Cannot delete. Loan has repayments!');
        // }

        $loan->delete();

        return redirect()->route('loan')
            ->with('success', 'Loan deleted successfully!');
    }

    private function loanRules(): array
    {
        return [
            'loan_category' => 'required|in:institutional,personal,interest_free,working_capital',
            // Sub-type only exists for institutional loans; previously this
            // was `nullable` for every category, so an institutional loan
            // with no sub-type passed validation and then hit the DB.
            'loan_sub_type' => 'nullable|required_if:loan_category,institutional|in:bank,nbfi',

            'bank_id'   => 'nullable|required_if:loan_sub_type,bank|exists:banks,id',
            'nbfi_id'   => 'nullable|required_if:loan_sub_type,nbfi|exists:microfinance_institutes,id',
            'investor_id' => 'nullable|required_if:loan_category,personal,interest_free,working_capital|exists:investors,id',

            'loan_amount'   => 'required|numeric|min:1',
            'interest_rate' => 'nullable|numeric|min:0',

            'start_date' => 'required|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',

            'status' => 'required|boolean',
        ];
    }

    private function cleanLoanData(array $validated): array
    {
        $subType = $validated['loan_sub_type'] ?? null;

        switch ($validated['loan_category']) {
            case 'institutional':
                if ($subType === 'bank') {
                    $validated['nbfi_id'] = null;
                    $validated['investor_id'] = null;
                } elseif ($subType === 'nbfi') {
                    $validated['bank_id'] = null;
                    $validated['investor_id'] = null;
                }
                break;

            case 'personal':
            case 'interest_free':
            case 'working_capital':
                // These categories are funded by an investor, not a
                // bank/NBFI, so there is no sub-type. NULL is correct here
                // and requires loans.loan_sub_type to be nullable in DB.
                $validated['bank_id'] = null;
                $validated['nbfi_id'] = null;
                $validated['loan_sub_type'] = null;

                if ($validated['loan_category'] === 'interest_free') {
                    $validated['interest_rate'] = 0;
                }
                break;
        }

        // Personal loans have no interest input in the UI; the form sends ''
        // (converted to null). Store 0 instead of NULL.
        $validated['interest_rate'] = $validated['interest_rate'] ?? 0;

        return $validated;
    }
}
