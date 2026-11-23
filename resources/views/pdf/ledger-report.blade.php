@extends('pdf.payroll-report.layout')

@php
    use Illuminate\Support\Str;

    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);

    // Account-type-aware Dr/Cr: Asset/Expense Dr-positive, Liability/Equity/Income Cr-positive.
    // This must match LedgerReport.vue formatAccountBalance()/formatCurrency() logic.
    $isDebitNature = in_array($account->account_type ?? null, ['Asset', 'Expense']);
    $drCr = function ($balance) use ($isDebitNature) {
        $num = (float) ($balance ?? 0);
        if ($num == 0) return '';
        if ($isDebitNature) {
            return $num >= 0 ? 'Dr' : 'Cr';
        }
        return $num >= 0 ? 'Cr' : 'Dr';
    };
@endphp

@section('title', 'Ledger Report — ' . ($account->account_name ?? ''))
@section('report_title', 'LEDGER — ' . strtoupper($account->account_name ?? ''))
@section('report_subtitle', $subtitle)

@section('content')

<!-- Account Info Bar -->
<table style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:9px;">
    <tr>
        <td style="padding:4px 8px; background:#f8fafc; border-radius:5px;">
            <span style="color:#6b7280;">Account Type:</span>
            <strong style="color:#1e3a8a; margin-left:6px;">{{ $account->account_type ?? '—' }}</strong>
            &nbsp;|&nbsp;
            <span style="color:#6b7280;">Opening Balance:</span>
            <strong style="color:#1e3a8a; margin-left:6px;">
                BDT {{ $fmt(abs($opening_balance)) }}
                {{ $drCr($opening_balance) }}
            </strong>
            &nbsp;|&nbsp;
            <span style="color:#6b7280;">Closing Balance:</span>
            <strong style="color:#1e3a8a; margin-left:6px;">
                BDT {{ $fmt(abs($closing_balance)) }}
                {{ $drCr($closing_balance) }}
            </strong>
        </td>
    </tr>
</table>

<!-- Group by Month (chronological ASC — same order as running-balance calculation) -->
@php
    $grouped = collect($ledger)->groupBy('month_label')->sortBy(fn($entries) => $entries->first()['month_key'] ?? '');
    $serial = 1;
@endphp

@forelse($grouped as $monthLabel => $entries)
    <!-- Month Header -->
    <table class="data" style="margin-bottom:0;">
        <tr class="group-header">
            <td colspan="8">
                {{ $monthLabel }}
                <span style="color:#6b7280; font-weight:normal; margin-left:6px;">({{ $entries->count() }} transactions)</span>
            </td>
        </tr>
        <thead>
            <tr>
                <th class="center" style="width:30px;">#</th>
                <th>Date</th>
                <th>Journal No</th>
                <th>Type</th>
                <th>Description</th>
                <th class="right">Debit</th>
                <th class="right">Credit</th>
                <th class="right">Balance (Dr/Cr)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($entries as $tx)
                <tr>
                    <td class="center">{{ $serial++ }}</td>
                    <td>{{ \Carbon\Carbon::parse($tx['date'])->format('d-m-Y') }}</td>
                    <td style="font-weight:bold;">{{ $tx['voucher_no'] }}</td>
                    <td>{{ ucfirst($tx['type'] ?? '—') }}</td>
                    <td style="color:#6b7280;">{{ Str::limit($tx['description'] ?? '', 48) }}</td>
                    <td class="right">{{ floatval($tx['debit']) != 0 ? $fmt($tx['debit']) : '' }}</td>
                    <td class="right">{{ floatval($tx['credit']) != 0 ? $fmt($tx['credit']) : '' }}</td>
                    <td class="right" style="font-weight:bold; {{ $tx['balance'] < 0 ? 'color:#dc2626;' : '' }}">
                        {{ $tx['balance'] < 0 ? '(-) ' : '' }}{{ $fmt(abs($tx['balance'])) }}
                        {{ $drCr($tx['balance']) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div style="height:10px;"></div>
@empty
    <table class="data">
        <tbody>
            <tr><td colspan="8" class="empty" style="padding:24px;">No transactions found for this account.</td></tr>
        </tbody>
    </table>
@endforelse

<!-- Grand Total -->
@if(count($ledger) > 0)
<table class="data" style="border-top:3px solid #1e3a8a; table-layout:fixed;">
    <tfoot>
        <tr>
            <td colspan="5" style="font-weight:bold; font-size:11px; padding:8px; text-align:right; color:#374151;">
                Grand Total
            </td>
            <td class="right" style="font-weight:bold; font-size:11px; padding:8px; color:#15803d; white-space:nowrap; min-width:80px; text-align:right;">
                BDT {{ $fmt($summary['total_debit']) }} Dr
            </td>
            <td class="right" style="font-weight:bold; font-size:11px; padding:8px; color:#dc2626; white-space:nowrap; min-width:80px; text-align:right;">
                BDT {{ $fmt($summary['total_credit']) }} Cr
            </td>
            <td class="right" style="padding:8px; font-size:11px; font-weight:bold; color:#1e3a8a; white-space:nowrap; text-align:right;">
                BDT {{ $fmt(abs($closing_balance)) }}
                {{ $drCr($closing_balance) }}
            </td>
        </tr>
        <tr>
            <td colspan="8" style="padding:8px; font-size:9px; color:#6b7280; background:#f8fafc;">
                Net Change: BDT {{ $fmt($summary['net_change']) }}
                | Total Transactions: {{ $summary['total_transactions'] }}
            </td>
        </tr>
    </tfoot>
</table>
@endif

@endsection
