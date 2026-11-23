@extends('pdf.payroll-report.layout')

@php
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
@endphp

@section('title', 'Profit - Loss')
@section('report_title', 'PROFIT - LOSS STATEMENT')
@section('report_subtitle', $subtitle)

@section('content')

<!-- INCOME -->
<table class="data">
    <thead>
        <tr>
            <th colspan="2" style="background:#f0fdf4; color:#166534; border-color:#bbf7d0;">
                INCOME / REVENUE
            </th>
        </tr>
        <tr>
            <th width="70%">Account</th>
            <th class="right">Amount (BDT)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($profitLoss['income'] as $item)
            <tr>
                <td>{{ $item['account_name'] }}</td>
                <td class="right" style="color:#15803d; font-weight:bold;">{{ number_format($item['balance'], 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="2" class="empty">No income transactions</td></tr>
        @endforelse
    </tbody>
    @if(count($profitLoss['income']) > 0)
    <tfoot>
        <tr>
            <td style="font-weight:bold;">Total Income</td>
            <td class="right" style="color:#15803d; font-weight:bold;">BDT {{ number_format($totals['total_income'], 2) }}</td>
        </tr>
    </tfoot>
    @endif
</table>

<div style="height:14px;"></div>

<!-- EXPENSES -->
<table class="data">
    <thead>
        <tr>
            <th colspan="2" style="background:#fef2f2; color:#991b1b; border-color:#fecaca;">
                EXPENSES
            </th>
        </tr>
        <tr>
            <th width="70%">Account</th>
            <th class="right">Amount (BDT)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($profitLoss['expense'] as $item)
            <tr>
                <td>{{ $item['account_name'] }}</td>
                <td class="right" style="color:#dc2626; font-weight:bold;">{{ number_format($item['balance'], 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="2" class="empty">No expense transactions</td></tr>
        @endforelse
    </tbody>
    @if(count($profitLoss['expense']) > 0)
    <tfoot>
        <tr>
            <td style="font-weight:bold;">Total Expenses</td>
            <td class="right" style="color:#dc2626; font-weight:bold;">BDT {{ number_format($totals['total_expense'], 2) }}</td>
        </tr>
    </tfoot>
    @endif
</table>

<!-- NET PROFIT / LOSS -->
<div style="height:14px;"></div>

<table class="data" style="border:2px solid {{ $totals['net_profit_loss'] >= 0 ? '1e3a8a' : '#dc2626' }};">
    <tbody>
        <tr>
            <td style="font-size:13px; font-weight:bold; padding:10px;">Net {{ $totals['net_profit_loss'] >= 0 ? 'PROFIT' : 'LOSS' }}</td>
            <td style="font-size:14px; font-weight:bold; text-align:right; padding:10px; {{ $totals['net_profit_loss'] >= 0 ? 'color:#15803d;' : 'color:#dc2626;' }}">
                BDT {{ number_format($totals['net_profit_loss'], 2) }}
            </td>
        </tr>
    </tbody>
</table>

@if(!empty($totals['is_profit']))
<div style="height:14px;"></div>
<table class="data">
    <thead>
        <tr>
            <th colspan="2" style="background:#eef2ff; color:#312e81; border-color:#c7d2fe;">
                PROFIT APPROPRIATIONS
            </th>
        </tr>
        <tr>
            <th width="70%">Particulars</th>
            <th class="right">Amount (BDT)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Charitable Fund Contribution ({{ rtrim(rtrim(number_format($totals['charitable_fund_rate'] ?? 5, 2, '.', ''), '0'), '.') }}% of Profit)</td>
            <td class="right">{{ number_format($totals['charitable_fund'] ?? 0, 2) }}</td>
        </tr>
        <tr>
            <td>Staff Profit Bonus ({{ rtrim(rtrim(number_format($totals['staff_bonus_rate'] ?? 5, 2, '.', ''), '0'), '.') }}% of Profit)</td>
            <td class="right">{{ number_format($totals['staff_profit_bonus'] ?? 0, 2) }}</td>
        </tr>
        <tr>
            <td style="font-weight:bold; background:#fffbeb;">Total Fund Allocated (Charitable + Staff Bonus)</td>
            <td class="right" style="font-weight:bold; background:#fffbeb; color:#92400e;">{{ number_format($totals['total_appropriations'] ?? 0, 2) }}</td>
        </tr>
        <tr>
            <td>Profit after appropriation</td>
            <td class="right">{{ number_format($totals['profit_after_appropriation'] ?? 0, 2) }}</td>
        </tr>
        <tr>
            <td>Government Tax Cut ({{ rtrim(rtrim(number_format($totals['govt_tax_rate'] ?? 27, 2, '.', ''), '0'), '.') }}% of profit after appropriation)</td>
            <td class="right" style="color:#c2410c; font-weight:bold;">{{ number_format($totals['govt_tax'] ?? 0, 2) }}</td>
        </tr>
    </tbody>
    <tfoot>
        <tr>
            <td style="font-weight:bold;">Profit after tax</td>
            <td class="right" style="color:#15803d; font-weight:bold;">BDT {{ number_format($totals['profit_after_tax'] ?? 0, 2) }}</td>
        </tr>
    </tfoot>
</table>
@endif

@endsection
