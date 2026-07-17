<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BankBranch;
use App\Models\Bank;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class BankBranchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $branchData = BankBranch::with('bank')
            ->where('branch_type','branch')
            ->orderBy('name', 'ASC')
            ->paginate(40);

        $mobileData = BankBranch::with('bank')
            ->where('branch_type','mobile')
            ->orderBy('id', 'ASC')
            ->get();

        $banks = Bank::select('id','bank_name')
            ->where('bank_type','bank')
            ->where('status',1)
            ->orderBy('bank_name', 'ASC')
            ->get();

        $mobileBanking = Bank::select('id','bank_name')
            ->where('bank_type','mobile_banking')
            ->where('status',1)
            ->orderBy('bank_name', 'ASC')
            ->get();

        return Inertia::render('bank_settings/BranchList', [
            'branchData' => $branchData,
            'mobileData' => $mobileData,
            'banks' => $banks,
            'mobileBanking' => $mobileBanking,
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
            'bank_id'     => 'required|exists:banks,id',
            'name'        => 'required|string|max:255',
            'bank_account_no'=> 'required|string|max:255',
            'account_type'=> 'required|string|max:255',
            'account_holder_type'=> 'required|string|max:255',
            'branch_code' => 'nullable|string|max:255',
            'phone'       => 'nullable|string|max:20',
            'email'       => 'nullable|email|max:255',
            'address'     => 'nullable|string',
            'status'      => 'required|boolean',
        ]);

        BankBranch::create($validated);

        return redirect()->route('branch')
            ->with('success', 'Branch created successfully!');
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
       $branch = BankBranch::findOrFail($id);

        $validated = $request->validate([
            'bank_id'     => 'required|exists:banks,id',
            'name'        => 'required|string|max:255',
            'bank_account_no'=> 'required|string|max:255',
            'account_type'=> 'required|string|max:255',
            'account_holder_type'=> 'required|string|max:255',
            'branch_code' => 'nullable|string|max:255',
            'phone'       => 'nullable|string|max:20',
            'email'       => 'nullable|email|max:255',
            'address'     => 'nullable|string',
            'status'      => 'required|boolean',
        ]);

        $branch->update($validated);

        return redirect()->back()->with('success', 'Branch updated successfully.');
    }


    public function branchSetupStatus($id)
    {
        $branch = BankBranch::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $branch->status = $branch->status == 1 ? 0 : 1;
        $branch->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $branch = BankBranch::find($id);

        $branch->delete();

        return to_route('branch');
    }

    public function mobileAccountStore(Request $request)
    {
        $validated = $request->validate([
            'bank_id'          => 'required|exists:banks,id',
            'bank_account_no'  => 'required|string|max:255',
            'account_type'=> 'required|string|max:255',
            'status'           => 'nullable|boolean',
        ]);

        BankBranch::create([
            'bank_id'         => $validated['bank_id'],
            'bank_account_no' => $validated['bank_account_no'],
            'account_type'    => $validated['account_type'],
            'branch_type'     => 'mobile',
            'status'          => $request->boolean('status'), // safer way
        ]);

        return back()->with('success', 'Mobile account created successfully!');
    }


    public function mobileAccountUpdate(Request $request, string $id)
    {
        $mobile = BankBranch::findOrFail($id);

        $validated = $request->validate([
            'bank_id'          => 'required|exists:banks,id',
            'bank_account_no'  => 'required|string|max:255',
            'account_type'=> 'required|string|max:255',
            'status'           => 'nullable|boolean',
        ]);

        $mobile->update([
            'bank_id'         => $validated['bank_id'],
            'bank_account_no' => $validated['bank_account_no'],
            'account_type'    => $validated['account_type'],
            'status'          => $request->boolean('status'), // safer way
        ]);

        return back()->with('success', 'Mobile account updated successfully.');
    }

}
