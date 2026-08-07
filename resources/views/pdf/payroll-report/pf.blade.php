@extends('pdf.payroll-report.layout')

@php
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
@endphp

@section('title', 'Employee Wise PF Report')
@section('report_title', 'Employee Wise PF Report')
@section('report_subtitle', 'Provident Fund Summary')

@section('content')
<table class="data">
    <thead>
        <tr>
            <th>Employee</th>
            <th>Department</th>
            <th class="center">Months</th>
            <th class="right">Total Gross</th>
            <th class="right">PF (Employee)</th>
            <th class="right">PF (Company)</th>
            <th class="right">Total PF</th>
            <th class="right">Paid</th>
            <th class="right">Unpaid</th>
        </tr>
    </thead>
    <tbody>
        @forelse($employeePf as $pf)
            <tr>
                <td>
                    <div class="emp-name">{{ $pf->employee_name }}</div>
                    <div class="emp-code">{{ $pf->employee_code }}</div>
                </td>
                <td>{{ $pf->department_name ?? '—' }}</td>
                <td class="center">{{ $pf->months_count }}</td>
                <td class="right"> {{ $fmt($pf->total_gross) }}</td>
                <td class="right c-indigo"> {{ $fmt($pf->total_pf_employee) }}</td>
                <td class="right c-indigo"> {{ $fmt($pf->total_pf_employer) }}</td>
                <td class="right c-indigo" style="font-weight:bold"> {{ $fmt($pf->total_pf) }}</td>
                <td class="right c-green"> {{ $fmt($pf->paid_pf) }}</td>
                <td class="right c-red"> {{ $fmt($pf->unpaid_pf) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">No records found</td></tr>
        @endforelse
    </tbody>
    @if(count($employeePf) > 0)
        <tfoot>
            <tr>
                <td colspan="3" style="font-weight:bold">Total</td>
                <td class="right" style="font-weight:bold">BDT {{ $fmt($employeePf->sum('total_gross')) }}</td>
                <td class="right c-indigo" style="font-weight:bold">BDT {{ $fmt($employeePf->sum('total_pf_employee')) }}</td>
                <td class="right c-indigo" style="font-weight:bold">BDT {{ $fmt($employeePf->sum('total_pf_employer')) }}</td>
                <td class="right c-indigo" style="font-weight:bold">BDT {{ $fmt($employeePf->sum('total_pf')) }}</td>
                <td class="right c-green" style="font-weight:bold">BDT {{ $fmt($employeePf->sum('paid_pf')) }}</td>
                <td class="right c-red" style="font-weight:bold">BDT {{ $fmt($employeePf->sum('unpaid_pf')) }}</td>
            </tr>
        </tfoot>
    @endif
</table>
@endsection
