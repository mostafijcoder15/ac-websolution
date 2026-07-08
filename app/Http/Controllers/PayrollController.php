<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PayrollMonth;
use App\Models\PayrollDetail;
use App\Models\Employee;
use App\Models\PfPolicy;
use App\Models\ProvidentFund;
use App\Services\PayrollService;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use DB;

class PayrollController extends Controller
{
    public function __construct(protected PayrollService $payrollService) {}
    /**
     * Display a listing of the resource.
     */
    // Controller ঠিক আছে — শুধু একটা fix করুন
    public function index()
    {
        $payrolls = PayrollMonth::query()
            ->select('payroll_months.*')
            ->withCount('payrollDetails')
            ->selectRaw('
                COALESCE(
                    (SELECT SUM(net_salary)
                    FROM payroll_details
                    WHERE payroll_month_id = payroll_months.id), 0
                ) AS total_net
            ')
            ->selectRaw('
                COALESCE(
                    (SELECT SUM(gross_salary)
                    FROM payroll_details
                    WHERE payroll_month_id = payroll_months.id), 0
                ) AS total_gross
            ')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(12);

        return Inertia::render('Payroll/Index', [
            'payrolls' => $payrolls,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $pfPolicies = PfPolicy::where('is_active', true)
        ->orderBy('min_salary')
        ->get(['id', 'label', 'min_salary', 'max_salary',
               'employee_contribution', 'employer_contribution']);

        $employees = Employee::where('status', 'active')
            ->with(['department', 'salaryStructures' => fn($q) => $q->where('is_active', true)->latest()])
            ->select('id', 'name', 'employee_id', 'department_id')
            ->get()
            ->map(function ($e) use ($pfPolicies) {
                $gross = $e->salaryStructures->first()?->gross_salary ?? 0;
                $overridePolicyId = $e->salaryStructures->first()?->pf_policy_id;

                // Auto-detect policy
                $policy = PfPolicy::resolveForSalary($gross, $overridePolicyId);

                return [
                    'id'                    => $e->id,
                    'name'                  => $e->name,
                    'employee_id'           => $e->employee_id,
                    'department'            => $e->department?->name,
                    'gross'                 => $gross,
                    'pf_policy_id'          => $policy?->id,           // ← detected policy
                    'pf_employee'           => $policy?->employee_contribution ?? 0,
                    'pf_employer'           => $policy?->employer_contribution ?? 0,
                ];
            });

        return Inertia::render('Payroll/Generate', [
            'employees'       => $employees,
            'existing_months' => PayrollMonth::select('year', 'month', 'status')->get(),
            'pf_policies'     => $pfPolicies,
        ]);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'year'         => 'required|integer|min:2020|max:2099',
            'month'        => 'required|integer|min:1|max:12',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:employees,id',
            'pf_overrides'              => 'nullable|array',
            'pf_overrides.*'            => 'nullable|integer|exists:pf_policies,id',
        ]);

        // Duplicate check
        $existing = PayrollMonth::where('year', $request->year)
            ->where('month', $request->month)
            ->first();

        if ($existing && empty($request->employee_ids)) {
            return back()->with('error', 'Payroll already generated for this month.');
        }

        $payrollMonth = $existing ?? PayrollMonth::create([
            'year'         => $request->year,
            'month'        => $request->month,
            'salary_month' => Carbon::create($request->year, $request->month, 1)->toDateString(),
            'status'       => 'draft',
            'created_by'   => auth()->id(),
        ]);


        $count = $this->payrollService->generate(
            $payrollMonth,
            $request->employee_ids ?? [],
            $request->pf_overrides ?? []
        );

        return redirect()->route('payroll.show', $payrollMonth->id)
            ->with('success', "{$count} employees payroll generated successfully.");
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(PayrollMonth $payroll)
    {
        $payroll->load([
            'payrollDetails' => fn($q) => $q->with(['employee.department', 'employee.designation'])
                ->orderBy('employee_id'),
            'approvedBy',
        ]);

        $summary = [
            'total_employees' => $payroll->payrollDetails->count(),
            'total_gross'     => $payroll->payrollDetails->sum('gross_salary'),
            'total_deduction' => $payroll->payrollDetails->sum('total_deduction'),
            'total_net'       => $payroll->payrollDetails->sum('net_salary'),
            'paid_count'      => $payroll->payrollDetails->where('payment_status', 'paid')->count(),
            'unpaid_count'    => $payroll->payrollDetails->where('payment_status', 'unpaid')->count(),
        ];

        return Inertia::render('Payroll/Show', [
            'payroll' => $payroll,
            'summary' => $summary,
        ]);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function approve(PayrollMonth $payroll)
    {
        if ($payroll->status !== 'draft') {
            return back()->with('error', 'Only draft payroll can be approved.');
        }

        $payroll->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Payroll approved successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    // Single Employee Payment
    public function pay(Request $request, PayrollDetail $detail)
    {
        $request->validate([
            'payment_method'        => 'required|in:cash,bank,mfs',
            'payment_date'          => 'required|date',
            'transaction_reference' => 'nullable|string|max:100',
            'payment_notes'         => 'nullable|string',
        ]);

        $detail->update([
            'payment_status'        => 'paid',
            'payment_method'        => $request->payment_method,
            'payment_date'          => $request->payment_date,
            'transaction_reference' => $request->transaction_reference,
            'payment_notes'         => $request->payment_notes,
            'paid_by'               => auth()->id(),
            'paid_at'               => now(),
        ]);

        // সব paid হলে payroll month disburse করুন
        $allPaid = $detail->payrollMonth->payrollDetails()
            ->where('payment_status', 'unpaid')->doesntExist();

        if ($allPaid) {
            $detail->payrollMonth->update([
                'status'       => 'disbursed',
                'payment_date' => $request->payment_date,
            ]);
        }

        return back()->with('success', 'Payment recorded successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    // Bulk Payment
    public function bulkPay(Request $request, PayrollMonth $payroll)
    {
        $request->validate([
            'payment_method'        => 'required|in:cash,bank,mfs',
            'payment_date'          => 'required|date',
            'transaction_reference' => 'nullable|string|max:100',
            'payment_notes'         => 'nullable|string',
            'detail_ids'            => 'required|array',
            'detail_ids.*'          => 'exists:payroll_details,id',
        ]);

        PayrollDetail::whereIn('id', $request->detail_ids)
            ->where('payment_status', 'unpaid')
            ->update([
                'payment_status'        => 'paid',
                'payment_method'        => $request->payment_method,
                'payment_date'          => $request->payment_date,
                'transaction_reference' => $request->transaction_reference,
                'payment_notes'         => $request->payment_notes,
                'paid_by'               => auth()->id(),
                'paid_at'               => now(),
            ]);

        $allPaid = $payroll->payrollDetails()
            ->where('payment_status', 'unpaid')->doesntExist();

        if ($allPaid) {
            $payroll->update([
                'status'       => 'disbursed',
                'payment_date' => $request->payment_date,
            ]);
        }

        return back()->with('success', 'Bulk payment recorded successfully.');
    }

    // Payslip
    public function payslip(PayrollDetail $detail)
    {
        $detail->load(['employee.department', 'employee.designation', 'payrollMonth']);

        return Inertia::render('Payroll/Payslip', [
            'detail' => $detail,
        ]);
    }



    public function downloadPayslip($id)
    {
        $detail = PayrollDetail::with([
            'employee.department',
            'employee.designation',
            'payrollMonth'
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.payslip', compact('detail'));

        return $pdf->download(
            'Payslip-'.$detail->employee->employee_id.'.pdf'
        );
    }


    public function destroy($id)
    {
        $payroll = PayrollMonth::findOrFail($id);
        // Disbursed → delete করা যাবে না
        // if ($payroll->status === 'disbursed') {
        //     return back()->with('error', 'Disbursed payroll cannot be deleted.');
        // }

        // // কোনো employee paid হলেও delete করা যাবে না
        // $hasPaid = $payroll->payrollDetails()
        //     ->where('payment_status', 'paid')
        //     ->exists();

        // if ($hasPaid) {
        //     return back()->with('error', 'Cannot delete. Some employees are already paid.');
        // }

        DB::transaction(function () use ($payroll) {
            // PF ledger entries delete করুন আগে
            $detailIds = $payroll->payrollDetails()->pluck('id');
            ProvidentFund::whereIn('payroll_detail_id', $detailIds)->delete();

            // payroll_details CASCADE delete হবে automatically
            $payroll->delete();
        });

        return redirect()->route('payroll.index')
            ->with('success', 'Payroll deleted successfully.');
    }
}
