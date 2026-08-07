@extends('pdf.payroll-report.layout')

@php
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
@endphp

@section('title', 'Employee Wise Tax Report')
@section('report_title', 'Employee Wise Tax Report')
@section('report_subtitle', 'Income Tax Summary')

@section('content')
<table class="data">
    <thead>
        <tr>
            <th>Employee</th>
            <th>Department</th>
            <th class="center">Months</th>
            <th class="right">Total Gross</th>
            <th class="right">Total Income Tax</th>
            <th class="right">Paid Tax</th>
            <th class="right">Unpaid Tax</th>
        </tr>
    </thead>
    <tbody>
        @forelse($employeeTax as $tax)
            <tr>
                <td>
                    <div class="emp-name">{{ $tax->employee_name }}</div>
                    <div class="emp-code">{{ $tax->employee_code }}</div>
                </td>
                <td>{{ $tax->department_name ?? '—' }}</td>
                <td class="center">{{ $tax->months_count }}</td>
                <td class="right"> {{ $fmt($tax->total_gross) }}</td>
                <td class="right c-orange" style="font-weight:bold"> {{ $fmt($tax->total_income_tax) }}</td>
                <td class="right c-green"> {{ $fmt($tax->paid_tax) }}</td>
                <td class="right c-red"> {{ $fmt($tax->unpaid_tax) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">No records found</td></tr>
        @endforelse
    </tbody>
    @if(count($employeeTax) > 0)
        <tfoot>
            <tr>
                <td colspan="2" style="font-weight:bold">Total</td>
                <td class="center" style="font-weight:bold">{{ $employeeTax->sum('months_count') }}</td>
                <td class="right" style="font-weight:bold">BDT {{ $fmt($employeeTax->sum('total_gross')) }}</td>
                <td class="right c-orange" style="font-weight:bold">BDT {{ $fmt($employeeTax->sum('total_income_tax')) }}</td>
                <td class="right c-green" style="font-weight:bold">BDT {{ $fmt($employeeTax->sum('paid_tax')) }}</td>
                <td class="right c-red" style="font-weight:bold">BDT {{ $fmt($employeeTax->sum('unpaid_tax')) }}</td>
            </tr>
        </tfoot>
    @endif
</table>
@endsection
