<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bank;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class BankController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $bankData = Bank::where('bank_type','bank')->orderBy('bank_name', 'ASC')->paginate(40);
        $mobileBankData = Bank::where('bank_type','mobile_banking')->orderBy('bank_name', 'ASC')->get();
        return Inertia::render('bank_settings/BankList', [
            'bankData' => $bankData,
            'mobileBankData' => $mobileBankData,
        ]);
    }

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
    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'bank_code' => 'nullable|string|max:30',
            'currency_type' => 'nullable|string|in:BDT,USD,Dual Currency (BDT & USD)',
            'status'  => 'nullable|boolean',
        ]);

        Bank::create($validated);

        return redirect()->route('bank')
            ->with('success', 'Bank created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $bank = Bank::findOrFail($id);

        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'bank_code' => 'nullable|string|max:30',
            'currency_type' => 'nullable|string|in:BDT,USD,Dual Currency (BDT & USD)',
            'status'  => 'nullable|boolean',
        ]);

        $bank->update([
            'bank_name' => $validated['bank_name'],
            'short_name' => $validated['short_name'],
            'bank_code' => $validated['bank_code'],
            'currency_type' => $validated['currency_type'] ?? 'BDT',
            'status' => $validated['status'],
        ]);

        return redirect()->back()->with('success', 'Bank updated successfully.');
    }

    public function bankSetupStatus($id)
    {
        $bank = Bank::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $bank->status = $bank->status == 1 ? 0 : 1;
        $bank->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $bank = Bank::find($id);

        $bank->delete();

        return to_route('bank');
    }

    public function mobileBankStore(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'status'  => 'nullable|boolean',
        ]);

        Bank::create([
            'bank_name' => $validated['bank_name'],
            'bank_type' => 'mobile_banking',
            'status'    => $validated['status'], // optional default
        ]);

        return back()->with('success', 'Mobile banking created successfully!');
    }

    public function mobileBankUpdate(Request $request, string $id)
    {
        $bank = Bank::findOrFail($id);

        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'status'  => 'nullable|boolean',
        ]);

        $bank->update([
            'bank_name' => $validated['bank_name'],
            'status' => $validated['status'],
        ]);

        return redirect()->back()->with('success', 'Mobile banking updated successfully.');
    }

}
