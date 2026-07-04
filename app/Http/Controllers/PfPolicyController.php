<?php

namespace App\Http\Controllers;

use App\Models\PfPolicy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PfPolicyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Inertia::render('PfPolicy/Index', [
            'policies' => PfPolicy::orderBy('min_salary')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'label'                 => 'required|string|max:100',
            'min_salary'            => 'required|numeric|min:0',
            'max_salary'            => 'nullable|numeric|gt:min_salary',
            'employee_contribution' => 'required|numeric|min:0',
            'employer_contribution' => 'required|numeric|min:0',
        ]);

        PfPolicy::create($request->all());

        return back()->with('success', 'PF Policy created successfully.');
    }

    public function update(Request $request, PfPolicy $pfPolicy)
    {
        $request->validate([
            'label'                 => 'required|string|max:100',
            'min_salary'            => 'required|numeric|min:0',
            'max_salary'            => 'nullable|numeric|gt:min_salary',
            'employee_contribution' => 'required|numeric|min:0',
            'employer_contribution' => 'required|numeric|min:0',
            'is_active'             => 'boolean',
        ]);

        $pfPolicy->update($request->all());

        return back()->with('success', 'PF Policy updated successfully.');
    }

    public function destroy($id)
    {
        $pfPolicy = PfPolicy::findOrFail($id);
        // যদি কোনো employee এই policy use করছে
        if ($pfPolicy->salaryStructures()->exists()) {
            return back()->with('error', 'Cannot delete — employees are using this policy.');
        }

        $pfPolicy->delete();

        return back()->with('success', 'PF Policy deleted.');
    }

    public function toggleStatus($id)
    {
        $pfPolicy = PfPolicy::findOrFail($id);
        $pfPolicy->update(['is_active' => !$pfPolicy->is_active]);
        return back()->with('success', 'Status updated.');
    }
}
