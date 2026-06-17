<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vendor;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Country;

class VendorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $vendorData = Vendor::with('country')->orderBy('name', 'ASC')->paginate(10);
        $countries = Country::select('id','name')->where('status', 1)->orderBy('name', 'ASC')->get();
        return Inertia::render('vendor/VendorList', [
            'vendorData' => $vendorData,
            'countries' => $countries,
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
            'name'    => 'required|string|max:255',
            'country_id' => 'nullable',
            'email'   => 'nullable|email|max:255',
            'phone'   => 'nullable|string|max:20',
            'status'  => 'nullable|boolean',
            'address' => 'nullable|string',
        ]);

        Vendor::create($validated);


        return redirect()->route('vendor')
            ->with('success', 'Vendor created successfully!');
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
        $vendorUpdate = Vendor::findOrFail($id);

        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'country_id' => 'nullable',
            'email'   => 'nullable|email|max:255',
            'phone'   => 'nullable|string|max:20',
            'status'  => 'nullable|boolean',
            'address' => 'nullable|string',
        ]);

        $vendorUpdate->update([
            'name'    => $validated['name'],
            'country_id'=> $validated['country_id'],
            'email'   => $validated['email'],
            'phone'   => $validated['phone'],
            'status'  => $validated['status'],
            'address' => $validated['address'],
        ]);

        return redirect()->back()->with('success', 'Vendor updated successfully.');
    }

    public function vendorStatus($id)
    {
        $vendor = Vendor::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $vendor->status = $vendor->status == 1 ? 0 : 1;
        $vendor->save();

        return back()->with('success', 'Status updated successfully.');
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $vendor = Vendor::find($id);

        $vendor->delete();

        return to_route('vendor');
    }
}
