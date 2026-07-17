<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use DB;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $parents = Department::where('is_active', true)
            ->whereNull('parent_id')
            ->select('id', 'name', 'code')
            ->get();

        $departments = Department::with('parent')
            ->withCount('children')
            ->latest()
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('Department/Index', [
            'departments' => $departments,
            'parents'     => $parents,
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
            'code'      => 'required|string|max:50|unique:departments,code',
            'parent_id' => 'nullable|exists:departments,id',
            'is_active' => 'required|boolean',
        ]);

        Department::create($validated);

        return redirect()->route('hr.department.index')
            ->with('success', 'Department created successfully!');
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
        $department = Department::findOrFail($id);

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'code'      => 'required|string|max:50|unique:departments,code',
            'parent_id' => 'nullable|exists:departments,id',
            'is_active' => 'required|boolean',
        ]);

        $department->update($validated);

        return redirect()->route('hr.department.index')
            ->with('success', 'Department updated successfully!');
    }

    public function toggleStatus($id)
    {
        $department = Department::findOrFail($id);

        // Toggle status (1 = Active, 0 = Inactive)
        $department->is_active = $department->is_active == 1 ? 0 : 1;
        $department->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $department = Department::find($id);

        $department->delete();

        return to_route('hr.department.index');
    }
}
