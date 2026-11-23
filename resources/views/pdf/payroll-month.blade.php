@extends('pdf.payroll-report.layout')

@php
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
    $statusClass = ['draft' => 'background:#fef3c7; color:#92400e;', 'approved' => 'background:#dcfce7; color:#15803d;', 'disbursed' => 'background:#dbeafe; color:#1d4ed8;'];
@endphp

@section('title', 'Payroll — ' . $monthLabel)
@section('report_title', 'PAYROLL — ' . strtoupper($monthLabel))
@section('report_subtitle', $payroll->payrollDetails->count() . ' employees')

@section('content')
<!-- Summary bar -->
<table style="width:100%; border-collapse:collapse; margin-bottom:14px; font-size:9px;">
    <tr>
        <td style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:6px; padding:8px 12px; text-align:center;">
            <div style="color:#0369a1; font-size:8px;">Total Gross</div>
            <div style="font-size:13px; font-weight:bold; color:#0c4a6e;">BDT {{ $fmt($summary['total_gross']) }}</div>
        </td>
        <td style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; padding:8px 12px; text-align:center;">
            <div style="color:#15803d; font-size:8px;">Total Net</div>
            <div style="font-size:13px; font-weight:bold; color:#14532d;">BDT {{ $fmt($summary['total_net']) }}</div>
        </td>
        <td style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px; text-align:center;">
            <div style="color:#dc2626; font-size:8px;">Total Deduction</div>
            <div style="font-size:13px; font-weight:bold; color:#7f1d1d;">BDT {{ $fmt($summary['total_deduction']) }}</div>
        </td>
        <td style="background:#eef2ff; border:1px solid #c7d2fe; border-radius:6px; padding:8px 12px; text-align:center;">
            <div style="color:#4f46e5; font-size:8px;">Total PF (Emp+Com)</div>
            <div style="font-size:13px; font-weight:bold; color:#312e81;">BDT {{ $fmt($summary['total_pf']) }}</div>
        </td>
        <td style="background:#fff7ed; border:1px solid #fed7aa; border-radius:6px; padding:8px 12px; text-align:center;">
            <div style="color:#ea580c; font-size:8px;">Income Tax</div>
            <div style="font-size:13px; font-weight:bold; color:#7c2d12;">BDT {{ $fmt($summary['total_income_tax']) }}</div>
        </td>
        <td style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:8px 12px; text-align:center;">
            <div style="color:#475569; font-size:8px;">Employees</div>
            <div style="font-size:13px; font-weight:bold; color:#1e293b;">{{ $summary['total_employees'] }}</div>
        </td>
    </tr>
</table>

<!-- Status + Date Info -->
<table style="width:100%; margin-bottom:14px; font-size:9px;">
    <tr>
        <td>
            <span style="{{ $statusClass[$payroll->status] ?? $statusClass['draft'] }} padding:3px 8px; border-radius:9999px; font-weight:bold; font-size:9px;">
                {{ ucfirst($payroll->status) }}
            </span>
            <span style="color:#6b7280; font-size:8px; margin-left:8px;">
                Period: {{ $monthLabel }} &nbsp;|&nbsp;
                Salary Month: {{ \Carbon\Carbon::parse($payroll->salary_month)->format('d M Y') }}
                @if($payroll->approvedBy)
                    &nbsp;|&nbsp; Approved by: {{ $payroll->approvedBy->name ?? '—' }}
                @endif
            </span>
        </td>
    </tr>
</table>

<!-- Employee Table -->
<table class="data">
    <thead>
        <tr>
            <th style="width:30px;" class="center">#</th>
            <th>Employee</th>
            <th>Department</th>
            <th class="right">Gross</th>
            <th class="right">PF (Emp)</th>
            <th class="right">PF (Com)</th>
            <th class="right">Tax</th>
            <th class="right">Deduction</th>
            <th class="right">Net Pay</th>
            <th class="center">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payroll->payrollDetails as $i => $d)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>
                    <div style="font-weight:bold;">{{ $d->employee?->name }}</div>
                    <div style="color:#9ca3af; font-size:8px;">{{ $d->employee?->employee_id }}</div>
                </td>
                <td style="color:#6b7280; font-size:9px;">{{ $d->employee?->department?->name ?? '—' }}</td>
                <td class="right">BDT {{ $fmt($d->gross_salary) }}</td>
                <td class="right c-indigo">BDT {{ $fmt($d->provident_fund_employee) }}</td>
                <td class="right c-indigo">BDT {{ $fmt($d->provident_fund_employer) }}</td>
                <td class="right c-orange">BDT {{ $fmt($d->income_tax) }}</td>
                <td class="right c-red">BDT {{ $fmt($d->total_deduction) }}</td>
                <td class="right" style="font-weight:bold; color:#15803d;">BDT {{ $fmt($d->net_salary) }}</td>
                <td class="center">
                    <span style="padding:2px 8px; border-radius:9999px; font-size:8px; font-weight:bold;
                        {{ $d->payment_status === 'paid' ? 'background:#dcfce7;color:#15803d;' : 'background:#fee2e2;color:#dc2626;' }}">
                        {{ ucfirst($d->payment_status ?? 'pending') }}
                    </span>
                </td>
            </tr>
        @empty
            <tr><td colspan="10" class="empty">No records found</td></tr>
        @endforelse
    </tbody>
    @if($payroll->payrollDetails->count() > 0)
    <tfoot>
        <tr>
            <td colspan="3" style="font-weight:bold;">Total</td>
            <td class="right" style="font-weight:bold;">BDT {{ $fmt($summary['total_gross']) }}</td>
            <td class="right c-indigo" style="font-weight:bold;">BDT {{ $fmt($payroll->payrollDetails->sum('provident_fund_employee')) }}</td>
            <td class="right c-indigo" style="font-weight:bold;">BDT {{ $fmt($payroll->payrollDetails->sum('provident_fund_employer')) }}</td>
            <td class="right c-orange" style="font-weight:bold;">BDT {{ $fmt($summary['total_income_tax']) }}</td>
            <td class="right c-red" style="font-weight:bold;">BDT {{ $fmt($summary['total_deduction']) }}</td>
            <td class="right" style="font-weight:bold; color:#15803d;">BDT {{ $fmt($summary['total_net']) }}</td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>

@endsection
