<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PayrollMonth;
use App\Models\PayrollDetail; 
use App\Models\Department;
use Inertia\Inertia;
use Inertia\Response;
use DB;

class PayrollReportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request)
    {
        $filters = $request->only(['year', 'month', 'department_id', 'payment_status', 'search']);

        // Summary cards — year wise
        $yearSummary = PayrollMonth::query()
            ->selectRaw('year,
                COUNT(*) as total_months,
                SUM(COALESCE((SELECT SUM(gross_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_gross,
                SUM(COALESCE((SELECT SUM(net_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_net,
                SUM(COALESCE((SELECT SUM(provident_fund_employee) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_pf
            ')
            ->when($filters['year'] ?? null, fn($q, $y) => $q->where('year', $y))
            ->groupBy('year')
            ->orderByDesc('year')
            ->get();

        // Monthly breakdown
        $months = PayrollMonth::query()
            ->with(['approvedBy'])
            ->withCount('payrollDetails')
            ->selectRaw('payroll_months.*,
                COALESCE((SELECT SUM(gross_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0) as total_gross,
                COALESCE((SELECT SUM(net_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0) as total_net,
                COALESCE((SELECT SUM(total_deduction) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0) as total_deduction,
                COALESCE((SELECT SUM(provident_fund_employee) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0) as total_pf_employee,
                COALESCE((SELECT SUM(provident_fund_employer) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0) as total_pf_employer,
                COALESCE((SELECT COUNT(*) FROM payroll_details WHERE payroll_month_id = payroll_months.id AND payment_status = "paid"), 0) as paid_count,
                COALESCE((SELECT COUNT(*) FROM payroll_details WHERE payroll_month_id = payroll_months.id AND payment_status = "unpaid"), 0) as unpaid_count
            ')
            ->when($filters['year'] ?? null, fn($q, $y) => $q->where('year', $y))
            ->when($filters['month'] ?? null, fn($q, $m) => $q->where('month', $m))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(12)
            ->withQueryString();

        // Detail records
        $details = PayrollDetail::query()
            ->with(['employee.department', 'employee.designation', 'payrollMonth'])
            ->join('payroll_months', 'payroll_months.id', '=', 'payroll_details.payroll_month_id')
            ->join('employees', 'employees.id', '=', 'payroll_details.employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->select('payroll_details.*')
            ->when($filters['year'] ?? null, fn($q, $y) => $q->where('payroll_months.year', $y))
            ->when($filters['month'] ?? null, fn($q, $m) => $q->where('payroll_months.month', $m))
            ->when($filters['department_id'] ?? null, fn($q, $d) => $q->where('employees.department_id', $d))
            ->when($filters['payment_status'] ?? null, fn($q, $s) => $q->where('payroll_details.payment_status', $s))
            ->when($filters['search'] ?? null, fn($q, $s) =>
                $q->where(function($q) use ($s) {
                    $q->where('employees.name', 'like', "%{$s}%")
                      ->orWhere('employees.employee_id', 'like', "%{$s}%");
                })
            )
            ->orderByDesc('payroll_months.year')
            ->orderByDesc('payroll_months.month')
            ->orderBy('employees.name')
            ->paginate(20)
            ->withQueryString();

        $departments = Department::orderBy('name')->get(['id', 'name']);

        $availableYears = PayrollMonth::selectRaw('DISTINCT year')
            ->orderByDesc('year')
            ->pluck('year');

        return Inertia::render('Payroll/Report', [
            'filters'        => $filters,
            'yearSummary'    => $yearSummary,
            'months'         => $months,
            'details'        => $details,
            'departments'    => $departments,
            'availableYears' => $availableYears,
        ]);
    }
}
