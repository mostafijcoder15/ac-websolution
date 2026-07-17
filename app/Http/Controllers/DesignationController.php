<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Designation;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use DB;

class DesignationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departments = Department::where('is_active', true)
            ->select('id', 'name', 'code')
            ->get();

        $designations = Designation::with('department')
            ->latest()
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('Designation/Index', [
            'designations' => $designations,
            'departments' => $departments,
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
                'name'      => 'required|string|max:255',
                'code'      => 'required|string|max:50|unique:designations,code',
                'department_id' => 'required|exists:departments,id',
                'is_active' => 'required|boolean',
            ],
            [
                'name.required'          => 'Designation name is required.',
                'name.max'               => 'Designation name may not be greater than 255 characters.',

                'code.required'          => 'Designation short name is required.',
                'code.max'               => 'Designation short name may not be greater than 50 characters.',
                'code.unique'            => 'This designation short name already exists.',

                'department_id.required' => 'Please select a department.',
                'department_id.exists'   => 'The selected department is invalid.',

                'is_active.required'     => 'Please select a status.',
                'is_active.boolean'      => 'Invalid status selected.',
            ]
        );

        Designation::create($validated);

        return redirect()->route('hr.designation.index')
            ->with('success', 'Designation created successfully!');
    }



    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $designation = Designation::findOrFail($id);

        $validated = $request->validate([
                'name'      => 'required|string|max:255',
                'code' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('designations', 'code')->ignore($designation->id),
                ],
                'department_id' => 'required|exists:departments,id',
                'is_active' => 'required|boolean',
            ],
            [
                'name.required'          => 'Designation name is required.',
                'name.max'               => 'Designation name may not be greater than 255 characters.',

                'code.required'          => 'Designation short name is required.',
                'code.max'               => 'Designation short name may not be greater than 50 characters.',
                'code.unique'            => 'This designation short name already exists.',

                'department_id.required' => 'Please select a department.',
                'department_id.exists'   => 'The selected department is invalid.',

                'is_active.required'     => 'Please select a status.',
                'is_active.boolean'      => 'Invalid status selected.',
            ]
        );

        $designation->update($validated);

        return redirect()->route('hr.designation.index')
            ->with('success', 'Designation updated successfully!');
    }

     public function toggleStatus($id)
    {
        $designation = Designation::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $designation->is_active = $designation->is_active == 1 ? 0 : 1;
        $designation->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $designation = Designation::find($id);

        $designation->delete();

        return to_route('hr.designation.index');
    }
}
