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

    public function index(Request $request){

        $filters = $request->only(['year', 'month', 'department_id', 'payment_status', 'search']);

        // ── Year-wise summary cards ──────────────────────────────
        $yearSummary = PayrollMonth::query()
            ->selectRaw('year,
                COUNT(*) as total_months,
                SUM(COALESCE((SELECT SUM(gross_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_gross,
                SUM(COALESCE((SELECT SUM(net_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_net,
                SUM(COALESCE((SELECT SUM(provident_fund_employee) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_pf,
                SUM(COALESCE((SELECT SUM(income_tax) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_income_tax
            ')
            ->when($request->filled('year'), fn($q) => $q->where('year', $request->year))
            ->groupBy('year')
            ->orderByDesc('year')
            ->get();



        // ── Monthly breakdown (per payroll run) ──────────────────


        $months = PayrollMonth::query()
            ->with(['approvedBy'])
            ->when($request->filled('year'), fn($q) => $q->where('year', $request->year))
            ->when($request->filled('month'), fn($q) => $q->where('month', $request->month))
            ->when($filters, function ($q) use ($request) {
                $q->whereHas('payrollDetails', function ($sub) use ($request) {
                    $sub->when($request->filled('department_id'), function ($s) use ($request) {
                            $s->whereHas('employee', fn($e) =>
                                $e->where('department_id', $request->department_id)
                            );
                        })
                        ->when($request->filled('payment_status'), fn($s) =>
                            $s->where('payment_status', $request->payment_status)
                        )
                        ->when($request->filled('search'), function ($s) use ($request) {
                            $search = $request->search;
                            $s->whereHas('employee', function ($e) use ($search) {
                                $e->where('name', 'like', "%{$search}%")
                                ->orWhere('employee_id', 'like', "%{$search}%");
                            });
                        });
                });
            })
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(12, ['*'], 'months_page')
            ->withQueryString();

        $monthIds = collect($months->items())->pluck('id');

        $aggregates = DB::table('payroll_details')
            ->join('employees', 'employees.id', '=', 'payroll_details.employee_id')
            ->whereIn('payroll_details.payroll_month_id', $monthIds)
            ->when($request->filled('department_id'), fn($q) =>
                $q->where('employees.department_id', $request->department_id)
            )
            ->when($request->filled('payment_status'), fn($q) =>
                $q->where('payroll_details.payment_status', $request->payment_status)
            )
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('employees.name', 'like', "%{$s}%")
                    ->orWhere('employees.employee_id', 'like', "%{$s}%");
                });
            })
            ->selectRaw('payroll_details.payroll_month_id,
                COUNT(*) as employees_count,
                SUM(payroll_details.gross_salary) as total_gross,
                SUM(payroll_details.net_salary) as total_net,
                SUM(payroll_details.total_deduction) as total_deduction,
                SUM(payroll_details.provident_fund_employee) as total_pf_employee,
                SUM(payroll_details.provident_fund_employer) as total_pf_employer,
                SUM(payroll_details.income_tax) as total_income_tax,
                SUM(CASE WHEN payroll_details.payment_status = "paid" THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payroll_details.payment_status = "unpaid" THEN 1 ELSE 0 END) as unpaid_count
            ')
            ->groupBy('payroll_details.payroll_month_id')
            ->get()
            ->keyBy('payroll_month_id');

        $months->getCollection()->transform(function ($pm) use ($aggregates) {
            $agg = $aggregates->get($pm->id);
            $pm->payroll_details_count = $agg->employees_count      ?? 0;
            $pm->total_gross           = $agg->total_gross          ?? 0;
            $pm->total_net             = $agg->total_net            ?? 0;
            $pm->total_deduction       = $agg->total_deduction       ?? 0;
            $pm->total_pf_employee     = $agg->total_pf_employee     ?? 0;
            $pm->total_pf_employer     = $agg->total_pf_employer     ?? 0;
            $pm->total_income_tax      = $agg->total_income_tax      ?? 0;
            $pm->paid_count            = $agg->paid_count            ?? 0;
            $pm->unpaid_count          = $agg->unpaid_count          ?? 0;
            return $pm;
        });



        // ── Employee-wise TOTAL (across all matching months) ─────
        $employeeSummary = DB::table('payroll_details')
            ->join('payroll_months', 'payroll_months.id', '=', 'payroll_details.payroll_month_id')
            ->join('employees', 'employees.id', '=', 'payroll_details.employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->select(
                'employees.id as employee_id',
                'employees.name as employee_name',
                'employees.employee_id as employee_code',
                'departments.name as department_name',
                DB::raw('COUNT(payroll_details.id) as months_count'),
                DB::raw('SUM(payroll_details.gross_salary) as total_gross'),
                DB::raw('SUM(payroll_details.net_salary) as total_net'),
                DB::raw('SUM(payroll_details.total_deduction) as total_deduction'),
                DB::raw('SUM(payroll_details.provident_fund_employee) as total_pf_employee'),
                DB::raw('SUM(payroll_details.provident_fund_employer) as total_pf_employer'),
                DB::raw('SUM(payroll_details.income_tax) as total_income_tax'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status = "paid" THEN 1 ELSE 0 END) as paid_months'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status = "unpaid" THEN 1 ELSE 0 END) as unpaid_months')
            )
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('month'), fn($q) => $q->where('payroll_months.month', $request->month))
            ->when($request->filled('department_id'), fn($q) => $q->where('employees.department_id', $request->department_id))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payroll_details.payment_status', $request->payment_status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('employees.name', 'like', "%{$s}%")
                    ->orWhere('employees.employee_id', 'like', "%{$s}%");
                });
            })
            ->groupBy('employees.id', 'employees.name', 'employees.employee_id', 'departments.name')
            ->orderBy('employees.name')
            ->paginate(20, ['*'], 'employees_page')
            ->withQueryString();

        // ── Detail records (unchanged, per-month rows) ───────────
        $details = PayrollDetail::query()
            ->with(['employee.department', 'employee.designation', 'payrollMonth'])
            ->join('payroll_months', 'payroll_months.id', '=', 'payroll_details.payroll_month_id')
            ->join('employees', 'employees.id', '=', 'payroll_details.employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->select('payroll_details.*')
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('month'), fn($q) => $q->where('payroll_months.month', $request->month))
            ->when($request->filled('department_id'), fn($q) => $q->where('employees.department_id', $request->department_id))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payroll_details.payment_status', $request->payment_status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('employees.name', 'like', "%{$s}%")
                    ->orWhere('employees.employee_id', 'like', "%{$s}%");
                });
            })
            ->orderByDesc('payroll_months.year')
            ->orderByDesc('payroll_months.month')
            ->orderBy('employees.name')
            ->paginate(20, ['*'], 'details_page')
            ->withQueryString();

        $departments = Department::orderBy('name')->get(['id', 'name']);

        $availableYears = PayrollMonth::selectRaw('DISTINCT year')
            ->orderByDesc('year')
            ->pluck('year');

        return Inertia::render('Payroll/Report', [
            'filters'         => $filters,
            'yearSummary'     => $yearSummary,
            'months'          => $months,
            'employeeSummary' => $employeeSummary,
            'details'         => $details,
            'departments'     => $departments,
            'availableYears'  => $availableYears,
        ]);
    }
}
