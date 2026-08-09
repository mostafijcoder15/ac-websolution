<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PayrollMonth;
use App\Models\PayrollDetail;
use App\Models\Department;
use Barryvdh\DomPDF\Facade\Pdf;
use Inertia\Inertia;
use Inertia\Response;
use DB;

class PayrollReportController extends Controller
{
    /**
     * Display the payroll report page.
     */
    public function index(Request $request)
    {
        // ── Year-wise summary cards ──────────────────────────────
        $yearSummary = PayrollMonth::query()
            ->selectRaw('year,
                COUNT(*) as total_months,
                SUM(COALESCE((SELECT SUM(gross_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_gross,
                SUM(COALESCE((SELECT SUM(net_salary) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_net,
                SUM(COALESCE((SELECT SUM(provident_fund_employee + provident_fund_employer) FROM payroll_details WHERE payroll_month_id = payroll_months.id), 0)) as total_pf,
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
            ->when($request->only(['year', 'month', 'department_id', 'payment_status', 'search']), function ($q) use ($request) {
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

        // ── Employee-wise TAX report (Year + search filters) ─────
        $employeeTax = DB::table('payroll_details')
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
                DB::raw('SUM(payroll_details.income_tax) as total_income_tax'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status = "paid" THEN payroll_details.income_tax ELSE 0 END) as paid_tax'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status != "paid" THEN payroll_details.income_tax ELSE 0 END) as unpaid_tax')
            )
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('employees.name', 'like', "%{$s}%")
                       ->orWhere('employees.employee_id', 'like', "%{$s}%");
                });
            })
            ->groupBy('employees.id', 'employees.name', 'employees.employee_id', 'departments.name')
            ->orderBy('employees.name')
            ->paginate(20, ['*'], 'tax_page')
            ->withQueryString();

        // ── Employee-wise PF report (Year + search filters) ──────
        $employeePf = DB::table('payroll_details')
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
                DB::raw('SUM(payroll_details.provident_fund_employee) as total_pf_employee'),
                DB::raw('SUM(payroll_details.provident_fund_employer) as total_pf_employer'),
                DB::raw('SUM(payroll_details.provident_fund_employee + payroll_details.provident_fund_employer) as total_pf'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status = "paid" THEN payroll_details.provident_fund_employee + payroll_details.provident_fund_employer ELSE 0 END) as paid_pf'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status != "paid" THEN payroll_details.provident_fund_employee + payroll_details.provident_fund_employer ELSE 0 END) as unpaid_pf')
            )
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('employees.name', 'like', "%{$s}%")
                       ->orWhere('employees.employee_id', 'like', "%{$s}%");
                });
            })
            ->groupBy('employees.id', 'employees.name', 'employees.employee_id', 'departments.name')
            ->orderBy('employees.name')
            ->paginate(20, ['*'], 'pf_page')
            ->withQueryString();

        // ── Detail records (per-month rows) ──────────────────────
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
            'filters'         => $request->only(['year', 'month', 'department_id', 'payment_status', 'search']),
            'yearSummary'     => $yearSummary,
            'months'          => $months,
            'employeeSummary' => $employeeSummary,
            'employeeTax'     => $employeeTax,
            'employeePf'      => $employeePf,
            'details'         => $details,
            'departments'     => $departments,
            'availableYears'  => $availableYears,
        ]);
    }

    /** Shared builder for employee-wise tax query. */
    private function employeeTaxQueryBuilder(Request $request)
    {
        return DB::table('payroll_details')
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
                DB::raw('SUM(payroll_details.income_tax) as total_income_tax'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status = "paid" THEN payroll_details.income_tax ELSE 0 END) as paid_tax'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status != "paid" THEN payroll_details.income_tax ELSE 0 END) as unpaid_tax')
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
            ->orderBy('employees.name');
    }

    /**
     * Download individual employee PF PDF — month-by-month, grouped by year.
     */
    public function downloadEmployeePfPdf(Request $request, int $employeeId)
    {
        $records = DB::table('payroll_details')
            ->join('payroll_months', 'payroll_months.id', '=', 'payroll_details.payroll_month_id')
            ->join('employees', 'employees.id', '=', 'payroll_details.employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->where('payroll_details.employee_id', $employeeId)
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('month'), fn($q) => $q->where('payroll_months.month', $request->month))
            ->select(
                'payroll_months.year',
                'payroll_months.month',
                'payroll_details.gross_salary',
                'payroll_details.provident_fund_employee',
                'payroll_details.provident_fund_employer',
                'payroll_details.payment_status',
                'employees.name as employee_name',
                'employees.employee_id as employee_code',
                'departments.name as department_name'
            )
            ->orderByDesc('payroll_months.year')
            ->orderBy('payroll_months.month')
            ->get();

        abort_if($records->isEmpty(), 404, 'No PF records found for this employee.');

        // Group: year → months[]
        $grouped = $records->groupBy('year')->map(function ($yearRows) {
            return [
                'months'             => $yearRows->sortBy('month')->values(),
                'year_total_gross'   => $yearRows->sum('gross_salary'),
                'year_total_pf_emp'  => $yearRows->sum('provident_fund_employee'),
                'year_total_pf_er'   => $yearRows->sum('provident_fund_employer'),
                'year_total_pf'      => $yearRows->sum(fn($r) => $r->provident_fund_employee + $r->provident_fund_employer),
                'year_paid_pf'       => $yearRows->where('payment_status', 'paid')->sum(fn($r) => $r->provident_fund_employee + $r->provident_fund_employer),
                'year_unpaid_pf'     => $yearRows->where('payment_status', '!=', 'paid')->sum(fn($r) => $r->provident_fund_employee + $r->provident_fund_employer),
            ];
        });

        $employee = $records->first();

        $pdf = Pdf::loadView('pdf.payroll-report.employee-pf', [
            'grouped'           => $grouped,
            'employee'          => $employee,
            'filters'           => $request->only(['year', 'month']),
            'generatedAt'       => now()->format('d M Y, h:i A'),
            'grandTotalGross'   => $records->sum('gross_salary'),
            'grandTotalPfEmp'   => $records->sum('provident_fund_employee'),
            'grandTotalPfEr'    => $records->sum('provident_fund_employer'),
            'grandTotalPf'      => $records->sum(fn($r) => $r->provident_fund_employee + $r->provident_fund_employer),
            'grandPaidPf'       => $records->where('payment_status', 'paid')->sum(fn($r) => $r->provident_fund_employee + $r->provident_fund_employer),
            'grandUnpaidPf'     => $records->where('payment_status', '!=', 'paid')->sum(fn($r) => $r->provident_fund_employee + $r->provident_fund_employer),
        ])->setPaper('a4', 'landscape');

        $filename = 'pf-report-' . $employee->employee_code . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Download the Tax tab report as PDF (Year + Name filtered).
     */
    public function downloadTaxPdf(Request $request)
    {
        $employeeTax = $this->employeeTaxQueryBuilder($request)->get();

        $pdf = Pdf::loadView('pdf.payroll-report.tax', [
            'employeeTax' => $employeeTax,
            'filters'     => $request->only(['year', 'search']),
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('employee-tax-report-' . now()->format('Ymd-His') . '.pdf');
    }

    /**
     * Download individual employee tax PDF — month-by-month, grouped by year.
     */
    public function downloadEmployeeTaxPdf(Request $request, int $employeeId)
    {
        $records = DB::table('payroll_details')
            ->join('payroll_months', 'payroll_months.id', '=', 'payroll_details.payroll_month_id')
            ->join('employees', 'employees.id', '=', 'payroll_details.employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->where('payroll_details.employee_id', $employeeId)
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('month'), fn($q) => $q->where('payroll_months.month', $request->month))
            ->select(
                'payroll_months.year',
                'payroll_months.month',
                'payroll_details.gross_salary',
                'payroll_details.income_tax',
                'payroll_details.payment_status',
                'employees.name as employee_name',
                'employees.employee_id as employee_code',
                'departments.name as department_name'
            )
            ->orderByDesc('payroll_months.year')
            ->orderBy('payroll_months.month')
            ->get();

        abort_if($records->isEmpty(), 404, 'No tax records found for this employee.');

        // Group: year → months[]
        $grouped = $records->groupBy('year')->map(function ($yearRows) {
            return [
                'months' => $yearRows->sortBy('month')->values(),
                'year_total_gross' => $yearRows->sum('gross_salary'),
                'year_total_tax' => $yearRows->sum('income_tax'),
                'year_paid_tax' => $yearRows->where('payment_status', 'paid')->sum('income_tax'),
                'year_unpaid_tax' => $yearRows->where('payment_status', '!=', 'paid')->sum('income_tax'),
            ];
        });

        $employee = $records->first();

        $pdf = Pdf::loadView('pdf.payroll-report.employee-tax', [
            'grouped'     => $grouped,
            'employee'    => $employee,
            'filters'     => $request->only(['year', 'month']),
            'generatedAt' => now()->format('d M Y, h:i A'),
            'grandTotalGross' => $records->sum('gross_salary'),
            'grandTotalTax' => $records->sum('income_tax'),
            'grandPaidTax' => $records->where('payment_status', 'paid')->sum('income_tax'),
            'grandUnpaidTax' => $records->where('payment_status', '!=', 'paid')->sum('income_tax'),
        ])->setPaper('a4', 'portrait');

        $filename = 'tax-report-' . $employee->employee_code . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Download the PF tab report as PDF (Year + Name filtered).
     */
    public function downloadPfPdf(Request $request)
    {
        $employeePf = DB::table('payroll_details')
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
                DB::raw('SUM(payroll_details.provident_fund_employee) as total_pf_employee'),
                DB::raw('SUM(payroll_details.provident_fund_employer) as total_pf_employer'),
                DB::raw('SUM(payroll_details.provident_fund_employee + payroll_details.provident_fund_employer) as total_pf'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status = "paid" THEN payroll_details.provident_fund_employee + payroll_details.provident_fund_employer ELSE 0 END) as paid_pf'),
                DB::raw('SUM(CASE WHEN payroll_details.payment_status != "paid" THEN payroll_details.provident_fund_employee + payroll_details.provident_fund_employer ELSE 0 END) as unpaid_pf')
            )
            ->when($request->filled('year'), fn($q) => $q->where('payroll_months.year', $request->year))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('employees.name', 'like', "%{$s}%")
                       ->orWhere('employees.employee_id', 'like', "%{$s}%");
                });
            })
            ->groupBy('employees.id', 'employees.name', 'employees.employee_id', 'departments.name')
            ->orderBy('employees.name')
            ->get();

        $pdf = Pdf::loadView('pdf.payroll-report.pf', [
            'employeePf' => $employeePf,
            'filters'    => $request->only(['year', 'search']),
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('employee-pf-report-' . now()->format('Ymd-His') . '.pdf');
    }
}
