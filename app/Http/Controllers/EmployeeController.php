<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Designation;
use App\Models\SalaryGrade;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use DB;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departments = Department::where('is_active', true)->select('id', 'name')->get();
        $designations = Designation::where('is_active', true)->select('id', 'name')->get();
        $salary_grades = SalaryGrade::where('is_active', true)->select(
            'id', 'name', 'min_basic', 'max_basic',
            'hra_percent', 'medical_allowance',
            'transport_allowance', 'mobile_allowance'
        )->get();


        $employees = Employee::with(['department', 'designation'])
            ->when(request('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('employee_id', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(request('department_id'), function ($query, $departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->when(request('designation_id'), function ($query, $designationId) {
                $query->where('designation_id', $designationId);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Employee/Index', [
            'employees' => $employees,
            'departments' => $departments,
            'designations' => $designations,
            'salary_grades' => $salary_grades,
            'filters' => request()->only([
                'search',
                'department_id',
                'designation_id',
            ]),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Employee/AddEmployee', [
            'departments'   => Department::where('is_active', true)->select('id', 'name')->get(),
            'designations'  => Designation::where('is_active', true)->select('id', 'name', 'department_id')->get(),
            'salary_grades' => SalaryGrade::where('is_active', true)->select('id', 'name', 'min_basic', 'max_basic', 'hra_percent', 'medical_allowance', 'transport_allowance', 'mobile_allowance')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'                  => 'required|string|max:255',
            'gender'                => 'required|in:male,female,other',
            'date_of_birth'         => 'required|date',
            'phone'                 => 'required|string|max:20',
            'email'                 => 'nullable|email|unique:employees,email',
            'nid'                   => 'nullable|string|unique:employees,nid',
            'tin'                   => 'nullable|string',
            'religion'              => 'nullable|string',
            'marital_status'        => 'nullable|in:single,married,divorced,widowed',
            'present_address'       => 'nullable|string',
            'permanent_address'     => 'nullable|string',
            'photo'                 => 'nullable|image|max:2048',
            'department_id'         => 'required|exists:departments,id',
            'designation_id'        => 'required|exists:designations,id',
            'salary_grade_id'       => 'nullable|exists:salary_grades,id',
            'employment_type'       => 'required|in:permanent,contractual,part_time,probation,intern',
            'join_date'             => 'required|date',
            'confirmation_date'     => 'nullable|date',
            'basic_salary'          => 'required|numeric|min:0',
            'house_rent_allowance'  => 'nullable|numeric|min:0',
            'medical_allowance'     => 'nullable|numeric|min:0',
            'transport_allowance'   => 'nullable|numeric|min:0',
            'mobile_allowance'      => 'nullable|numeric|min:0',
            'other_allowance'       => 'nullable|numeric|min:0',
            'bank_name'             => 'nullable|string',
            'bank_branch'           => 'nullable|string',
            'bank_account_number'   => 'nullable|string',
            'bank_routing_number'   => 'nullable|string',
            'emergency_contact_name'        => 'nullable|string',
            'emergency_contact_phone'       => 'nullable|string',
            'emergency_contact_relation'    => 'nullable|string',
        ]);

        // Generate Employee ID
        $lastEmployee = Employee::latest('id')->first();
        $employeeId   = 'EMP-' . str_pad(($lastEmployee ? $lastEmployee->id + 1 : 1), 4, '0', STR_PAD_LEFT);

        // Photo Upload
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $filename = time() . '_' . $photo->getClientOriginalName();

            // Ensure the folder exists
            if (!file_exists(public_path('storage/employees/photos'))) {
                mkdir(public_path('storage/employees/photos'), 0755, true);
            }

            // Move the file to public/storage/employees/photos
            $photo->move(public_path('storage/employees/photos'), $filename);

            // Save relative path in DB
            $photoPath = 'employees/photos/' . $filename;
        }

        $employee = Employee::create([
            'employee_id'       => $employeeId,
            'name'              => $request->name,
            'name_bn'           => $request->name_bn,
            'father_name'       => $request->father_name,
            'mother_name'       => $request->mother_name,
            'gender'            => $request->gender,
            'date_of_birth'     => $request->date_of_birth,
            'nid'               => $request->nid,
            'tin'               => $request->tin,
            'phone'             => $request->phone,
            'email'             => $request->email,
            'religion'          => $request->religion,
            'marital_status'    => $request->marital_status,
            'present_address'   => $request->present_address,
            'permanent_address' => $request->permanent_address,
            'photo'             => $photoPath,
            'department_id'     => $request->department_id,
            'designation_id'    => $request->designation_id,
            'salary_grade_id'   => $request->salary_grade_id,
            'employment_type'   => $request->employment_type,
            'join_date'         => $request->join_date,
            'confirmation_date' => $request->confirmation_date,
            'status'            => 'active',
            'bank_name'             => $request->bank_name,
            'bank_branch'           => $request->bank_branch,
            'bank_account_number'   => $request->bank_account_number,
            'bank_routing_number'   => $request->bank_routing_number,
            'emergency_contact_name'        => $request->emergency_contact_name,
            'emergency_contact_phone'       => $request->emergency_contact_phone,
            'emergency_contact_relation'    => $request->emergency_contact_relation,
            'created_by'        => auth()->id(),
        ]);

        // Salary Structure
        $gross = ($request->basic_salary ?? 0)
               + ($request->house_rent_allowance ?? 0)
               + ($request->medical_allowance ?? 0)
               + ($request->transport_allowance ?? 0)
               + ($request->mobile_allowance ?? 0)
               + ($request->other_allowance ?? 0);

        $employee->salaryStructures()->create([
            'basic_salary'          => $request->basic_salary,
            'house_rent_allowance'  => $request->house_rent_allowance ?? 0,
            'medical_allowance'     => $request->medical_allowance ?? 0,
            'transport_allowance'   => $request->transport_allowance ?? 0,
            'mobile_allowance'      => $request->mobile_allowance ?? 0,
            'other_allowance'       => $request->other_allowance ?? 0,
            'gross_salary'          => $gross,
            'effective_date'        => $request->join_date,
            'is_active'             => true,
            'created_by'            => auth()->id(),
        ]);

        return redirect()->route('hr.employee.index')
            ->with('success', 'Employee created successfully. ID: ' . $employeeId);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $employee = Employee::with([
            'department',
            'designation',
            'salaryGrade',
            'salaryStructures' => fn($q) => $q->orderByDesc('effective_date'),
        ])->findOrFail($id);

        return Inertia::render('Employee/Show', [
            'employee' => $employee,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $employee = Employee::with([
                'department',
                'designation',
                'salaryStructures' => fn($q) => $q->where('is_active', true)->latest(),
            ])
        ->findOrFail($id);

        return Inertia::render('Employee/EditEmployee', [
            'employee'      => $employee,
            'departments'   => Department::where('is_active', true)->select('id', 'name')->get(),
            'designations'  => Designation::where('is_active', true)->select('id', 'name', 'department_id')->get(),
            'salary_grades' => SalaryGrade::where('is_active', true)
                ->select(
                    'id',
                    'name',
                    'min_basic',
                    'max_basic',
                    'hra_percent',
                    'medical_allowance',
                    'transport_allowance',
                    'mobile_allowance'
                )
                ->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);

        $request->validate([
            'name'          => 'required|string|max:255',
            'gender'        => 'required|in:male,female,other',
            'date_of_birth' => 'required|date',
            'phone'         => 'required|string|max:20',
            'email'         => 'nullable|email|unique:employees,email,' . $employee->id,
            'nid'           => 'nullable|string|unique:employees,nid,' . $employee->id,
            'department_id' => 'required|exists:departments,id',
            'designation_id'=> 'required|exists:designations,id',
            'employment_type' => 'required|in:permanent,contractual,part_time,probation,intern',
            'join_date'     => 'required|date',
            'basic_salary'  => 'required|numeric|min:0',
        ]);

        $photoPath = $employee->photo;

        if ($request->hasFile('photo')) {

            // Delete old photo
            if (!empty($employee->photo) && file_exists(public_path('storage/' . $employee->photo))) {
                unlink(public_path('storage/' . $employee->photo));
            }

            $photo = $request->file('photo');
            $filename = time() . '_' . $photo->getClientOriginalName();

            // Ensure folder exists
            if (!file_exists(public_path('storage/employees/photos'))) {
                mkdir(public_path('storage/employees/photos'), 0755, true);
            }

            // Move new photo
            $photo->move(public_path('storage/employees/photos'), $filename);

            // Save path
            $photoPath = 'employees/photos/' . $filename;
        }

        $employee->update(array_merge($request->except(['photo', 'basic_salary', 'house_rent_allowance', 'medical_allowance', 'transport_allowance', 'mobile_allowance', 'other_allowance']), [
            'photo' => $photoPath,
        ]));

        // Update salary structure
        $gross = ($request->basic_salary ?? 0)
               + ($request->house_rent_allowance ?? 0)
               + ($request->medical_allowance ?? 0)
               + ($request->transport_allowance ?? 0)
               + ($request->mobile_allowance ?? 0)
               + ($request->other_allowance ?? 0);

        $employee->salaryStructures()->where('is_active', true)->update(['is_active' => false, 'end_date' => now()]);
        $employee->salaryStructures()->create([
            'basic_salary'         => $request->basic_salary,
            'house_rent_allowance' => $request->house_rent_allowance ?? 0,
            'medical_allowance'    => $request->medical_allowance ?? 0,
            'transport_allowance'  => $request->transport_allowance ?? 0,
            'mobile_allowance'     => $request->mobile_allowance ?? 0,
            'other_allowance'      => $request->other_allowance ?? 0,
            'gross_salary'         => $gross,
            'effective_date'       => now()->toDateString(),
            'is_active'            => true,
            'created_by'           => auth()->id(),
        ]);

        return redirect()->route('hr.employee.index')
            ->with('success', 'Employee updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);
        $employee->delete();
        return back()->with('success', 'Employee deleted successfully.');
    }
}
