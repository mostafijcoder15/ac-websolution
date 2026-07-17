<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\Loan;
use App\Models\Investor;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class InvestorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $reques)
    {
        $investors = Investor::latest()->paginate(40);

        return Inertia::render('Investor/InvestorList', [
            'investors' => $investors,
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
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:15',
            'type'  => 'required|in:working_capital,investor',
            'status'=> 'required|boolean',
        ]);

        Investor::create($validated);

        return redirect()->route('investor')
            ->with('success', 'Investor created successfully!');
    }

    /**
     * Display the specified resource.
     */


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $investor = Investor::findOrFail($id);

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:15',
            'type'  => 'required|in:working_capital,investor',
            'status'=> 'required|boolean',
        ]);

        $investor->update($validated);

        return redirect()->back()
            ->with('success', 'Investor updated successfully!');
    }

    public function investorSetupStatus($id)
    {
        $investor = Investor::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $investor->status = $investor->status == 1 ? 0 : 1;
        $investor->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $investor = Investor::find($id);

        $investor->delete();

        return to_route('investor');
    }
}
