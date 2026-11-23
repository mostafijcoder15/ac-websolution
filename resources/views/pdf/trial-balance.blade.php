@extends('pdf.payroll-report.layout')

@php
    use Illuminate\Support\Str;
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
@endphp

@section('title', 'Trial Balance')
@section('report_title', 'TRIAL BALANCE')
@section('report_subtitle', $asAtLabel)

@section('content')
<table class="data">
    <thead>
        <tr>
            <th class="center" style="width:35px;">#</th>
            <th class="right">Account Code</th>
            <th>Account Name</th>
            <th>Account Type</th>
            <th class="right">Debit (BDT)</th>
            <th class="right">Credit (BDT)</th>
            <th class="right">Balance (Dr/Cr)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($trialBalance as $index => $acc)
            @php
                $balance    = (float) $acc['balance'];
                $absBalance = abs($balance);
                $type       = $acc['account_type'] ?? 'Asset';
            @endphp
        <tr>
            <td class="center">{{ $index + 1 }}</td>
            <td class="right">{{ $acc['account_code'] }}</td>
            <td>{{ $acc['account_name'] }}</td>
            <td class="right">{{ $acc['account_type'] }}</td>
            <td class="right">{{ floatval($acc['debit']) != 0 ? $fmt($acc['debit']) : '' }}</td>
            <td class="right">{{ floatval($acc['credit']) != 0 ? $fmt($acc['credit']) : '' }}</td>
            <td class="right" style="font-weight:bold;">
                {{ $fmt(abs($balance)) }}
                @php
                    // Asset & Expense: positive = Dr, negative = Cr
                    // Liability, Equity, Income: positive = Cr, negative = Dr
                    $side = 'Dr';
                    if (in_array($type, ['Liability', 'Equity', 'Income'])) {
                        $side = $balance >= 0 ? 'Cr' : 'Dr';
                    } else {
                        // Asset, Expense
                        $side = $balance >= 0 ? 'Dr' : 'Cr';
                    }
                @endphp
                {{ $side }}
            </td>
        </tr>
        @empty
            <tr><td colspan="7" class="empty">No balances found</td></tr>
        @endforelse
    </tbody>
    @if(count($trialBalance) > 0)
    <tfoot>
        <tr>
            <td colspan="4" style="font-weight:bold; text-align:right;">Grand Total</td>
            <td class="right" style="font-weight:bold; color:#15803d;">BDT {{ $fmt($totals['total_debit']) }}</td>
            <td class="right" style="font-weight:bold; color:#dc2626;">BDT {{ $fmt($totals['total_credit']) }}</td>
            <td class="right" style="font-weight:bold; color:#1e3a8a;">
                BDT {{ $fmt($totals['difference']) }}
                {{ $totals['difference'] >= 0 ? 'Dr' : 'Cr' }}
            </td>
        </tr>
        <tr>
            <td colspan="7" style="padding:8px; background:#f8fafc; font-size:9px; color:#6b7280;">
                Total Accounts: {{ $totals['total_accounts'] }} &nbsp;|&nbsp; Difference: {{ $fmt($totals['difference']) }} BDT
            </td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
