@extends('pdf.payroll-report.layout')

@php
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
    $months = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
               7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
@endphp

@section('title', 'Individual PF Report - ' . $employee->employee_name)
@section('report_title', $employee->employee_name)
@section('report_subtitle', 'Individual Provident Fund Report')

@section('content')

<!-- Employee Info -->
<table style="width:100%; border-collapse:collapse; margin-bottom:14px; font-size:10px;">
    <tr>
        <td style="padding:4px 0; color:#6b7280; width:110px;">Employee Name</td>
        <td style="padding:4px 0; font-weight:bold;">{{ $employee->employee_name }}</td>
        <td style="padding:4px 0; color:#6b7280; width:110px;">Employee Code</td>
        <td style="padding:4px 0; font-weight:bold;">{{ $employee->employee_code }}</td>
    </tr>
    <tr>
        <td style="padding:4px 0; color:#6b7280;">Department</td>
        <td style="padding:4px 0;">{{ $employee->department_name ?? '—' }}</td>
        <td style="padding:4px 0; color:#6b7280;">Filter</td>
        <td style="padding:4px 0;">
            {{ $filters['year'] ?? 'All Years' }}
            @if(!empty($filters['month'])) / {{ $months[(int) $filters['month']] ?? $filters['month'] }} @endif
        </td>
    </tr>
</table>

@foreach($grouped as $year => $yearData)
    <table class="data" style="margin-bottom: 0;">
        <tr class="group-header">
            <td colspan="6">📅 {{ $year }}</td>
        </tr>
        <thead>
            <tr>
                <th>Month</th>
                <th class="right">Gross Salary</th>
                <th class="right">PF (Employee)</th>
                <th class="right">PF (Company)</th>
                <th class="right">Total PF</th>
                <th class="center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($yearData['months'] as $row)
                <tr>
                    <td>{{ $months[$row->month] ?? $row->month }}</td>
                    <td class="right">BDT {{ $fmt($row->gross_salary) }}</td>
                    <td class="right c-indigo">BDT {{ $fmt($row->provident_fund_employee) }}</td>
                    <td class="right c-indigo">BDT {{ $fmt($row->provident_fund_employer) }}</td>
                    <td class="right c-indigo" style="font-weight:bold;">BDT {{ $fmt($row->provident_fund_employee + $row->provident_fund_employer) }}</td>
                    <td class="center">
                        <span style="
                            padding: 2px 8px;
                            border-radius: 9999px;
                            font-size: 8px;
                            font-weight: bold;
                            {{ $row->payment_status === 'paid' ? 'background:#dcfce7; color:#15803d;' : 'background:#fee2e2; color:#dc2626;' }}
                        ">
                            {{ ucfirst($row->payment_status) }}
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td style="font-weight:bold;">{{ $year }} Total</td>
                <td class="right" style="font-weight:bold;">BDT {{ $fmt($yearData['year_total_gross']) }}</td>
                <td class="right c-indigo" style="font-weight:bold;">BDT {{ $fmt($yearData['year_total_pf_emp']) }}</td>
                <td class="right c-indigo" style="font-weight:bold;">BDT {{ $fmt($yearData['year_total_pf_er']) }}</td>
                <td class="right c-indigo" style="font-weight:bold;">BDT {{ $fmt($yearData['year_total_pf']) }}</td>
                <td class="center" style="font-size:8px; background:#eef2ff;">
                    <span style="color:#15803d;">Paid: BDT {{ $fmt($yearData['year_paid_pf']) }}</span><br>
                    <span style="color:#dc2626;">Unpaid: BDT {{ $fmt($yearData['year_unpaid_pf']) }}</span>
                </td>
            </tr>
        </tfoot>
    </table>
    <div style="height:10px;"></div>
@endforeach

<!-- Grand Total -->
@if(count($grouped) > 0)
<table class="data" style="border-top:3px solid #4f46e5;">
    <tfoot>
        <tr>
            <td style="font-weight:bold; font-size:11px; background:#eef2ff;">Grand Total (All Years)</td>
            <td class="right" style="font-weight:bold; font-size:11px; background:#eef2ff;">BDT {{ $fmt($grandTotalGross) }}</td>
            <td class="right c-indigo" style="font-weight:bold; font-size:11px; background:#eef2ff;">BDT {{ $fmt($grandTotalPfEmp) }}</td>
            <td class="right c-indigo" style="font-weight:bold; font-size:11px; background:#eef2ff;">BDT {{ $fmt($grandTotalPfEr) }}</td>
            <td class="right c-indigo" style="font-weight:bold; font-size:11px; background:#eef2ff;">BDT {{ $fmt($grandTotalPf) }}</td>
            <td class="center" style="font-size:8px; background:#eef2ff;">
                <span style="color:#15803d;">Paid: BDT {{ $fmt($grandPaidPf) }}</span><br>
                <span style="color:#dc2626;">Unpaid: BDT {{ $fmt($grandUnpaidPf) }}</span>
            </td>
        </tr>
    </tfoot>
</table>
@endif

@endsection
