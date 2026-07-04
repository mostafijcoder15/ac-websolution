<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PfPolicy extends Model
{

    protected $fillable = [
        'label',
        'min_salary',
        'max_salary',
        'employee_contribution',
        'employer_contribution',
        'is_active',
    ];

    

    public function salaryStructures(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EmployeeSalaryStructure::class, 'pf_policy_id');
    }

    public static function resolveForSalary(float $grossSalary, ?int $overridePolicyId = null): ?self
    {
        // Employee-specific override সবার আগে
        if ($overridePolicyId) {
            return self::where('id', $overridePolicyId)
                       ->where('is_active', true)
                       ->first();
        }

        // Salary range অনুযায়ী auto-detect
        return self::where('is_active', true)
            ->where('min_salary', '<=', $grossSalary)
            ->where(function ($q) use ($grossSalary) {
                $q->whereNull('max_salary')
                  ->orWhere('max_salary', '>=', $grossSalary);
            })
            ->orderByDesc('min_salary')
            ->first();
    }

}
