<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'employee_id',
        'name',
        'father_name',
        'mother_name',
        'gender',
        'date_of_birth',
        'nid',
        'tin',
        'phone',
        'email',
        'religion',
        'marital_status',
        'present_address',
        'permanent_address',
        'photo',
        'department_id',
        'designation_id',
        'heighest_education',
        'salary_grade_id',
        'employment_type',
        'join_date',
        'confirmation_date',
        'resign_date',
        'termination_date',
        'status',
        'bank_name',
        'bank_branch',
        'bank_account_number',
        'bank_routing_number',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'created_by',
    ];

    protected $casts = [
        'date_of_birth'    => 'date',
        'join_date'        => 'date',
        'confirmation_date'=> 'date',
        'resign_date'      => 'date',
        'termination_date' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function salaryGrade()
    {
        return $this->belongsTo(SalaryGrade::class);
    }

    public function salaryStructures()
    {
        return $this->hasMany(EmployeeSalaryStructure::class);
    }

    public function activeSalary()
    {
        return $this->hasOne(EmployeeSalaryStructure::class)->where('is_active', true)->latestOfMany();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
