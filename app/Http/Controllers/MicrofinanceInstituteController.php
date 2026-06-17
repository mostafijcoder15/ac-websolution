<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MicrofinanceInstitute;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class MicrofinanceInstituteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $microfinances = MicrofinanceInstitute::latest()->paginate(10);

        return Inertia::render('Microfinance/List', [
            'microfinances' => $microfinances,
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:100',
            'contact_person' => 'nullable|string|max:150',
            'phone' => 'required|string|max:15',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string',
            'status' => 'required|boolean',
        ]);

        MicrofinanceInstitute::create($validated);

        return redirect()->back()->with('success', 'Microfinance institute created successfully!');
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $microfinance = MicrofinanceInstitute::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:100',
            'contact_person' => 'nullable|string|max:150',
            'phone' => 'required|string|max:15',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string',
            'status' => 'required|boolean',
        ]);

        $microfinance->update($validated);

        return redirect()->back()->with('success', 'Microfinance institute updated successfully!');
    }


    public function microfinanceSetupStatus($id)
    {
        $microfinance = MicrofinanceInstitute::findOrFail($id);
        // Toggle status (1 = Active, 0 = Inactive)
        $microfinance->status = $microfinance->status == 1 ? 0 : 1;
        $microfinance->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $microfinance = MicrofinanceInstitute::find($id);

        $microfinance->delete();

        return to_route('microfinance');
    }
}
