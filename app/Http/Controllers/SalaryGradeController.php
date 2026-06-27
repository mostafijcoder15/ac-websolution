<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SalaryGrade;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use DB;

class SalaryGradeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $salaryGrades = SalaryGrade::latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('SalaryGrade/Index', [
            'salaryGrades' => $salaryGrades,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'code'                => 'required|string|max:50|unique:salary_grades,code',
            'min_basic'           => 'required|numeric|min:0',
            'max_basic'           => 'required|numeric|min:0|gte:min_basic',
            'hra_percent'         => 'required|numeric|min:0|max:100',
            'medical_allowance'   => 'nullable|numeric|min:0',
            'transport_allowance' => 'nullable|numeric|min:0',
            'mobile_allowance'    => 'nullable|numeric|min:0',
            'is_active'           => 'required|boolean',
        ]);

        SalaryGrade::create($validated);

        return redirect()->back()->with('success', 'Salary grade created successfully.');
    }



    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $salaryGrade = SalaryGrade::findOrFail($id);

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'code'                => ['required', 'string', 'max:50', Rule::unique('salary_grades', 'code')->ignore($salaryGrade->id)],
            'min_basic'           => 'required|numeric|min:0',
            'max_basic'           => 'required|numeric|min:0|gte:min_basic',
            'hra_percent'         => 'required|numeric|min:0|max:100',
            'medical_allowance'   => 'nullable|numeric|min:0',
            'transport_allowance' => 'nullable|numeric|min:0',
            'mobile_allowance'    => 'nullable|numeric|min:0',
            'is_active'           => 'required|boolean',
        ]);

        $salaryGrade->update($validated);

        return redirect()->back()->with('success', 'Salary grade updated successfully.');
    }

    public function toggleStatus($id)
    {
        $grade = SalaryGrade::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $grade->is_active = $grade->is_active == 1 ? 0 : 1;
        $grade->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $salaryGrade = SalaryGrade::findOrFail($id);
        $salaryGrade->delete();

        return redirect()->back()->with('success', 'Salary grade deleted successfully.');
    }
}
