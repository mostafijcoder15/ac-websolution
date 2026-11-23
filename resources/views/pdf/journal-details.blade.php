@extends('pdf.payroll-report.layout')

@php
    $fmt = fn($v) => number_format((float) ($v ?? 0), 2);
    $journalDate = \Carbon\Carbon::parse($journal->transaction_date)->format('d-m-Y');
@endphp

@section('title', 'Journal Entry — ' . $journal->voucher_no)
@section('report_title', 'JOURNAL ENTRY DETAILS')
@section('report_subtitle', $subtitle ?? ($journal->voucher_no . ' | ' . $journalDate))

@section('content')
<table style="width:100%; border-collapse:collapse; margin-bottom:14px; font-size:9px;">
    <tr>
        <td style="width:50%; padding:8px 10px; background:#f8fafc; border:1px solid #e5e7eb; vertical-align:top;">
            <div style="font-weight:bold; color:#1e3a8a; margin-bottom:6px;">Journal Information</div>
            <div><span style="color:#6b7280;">Voucher No:</span> <strong>{{ $journal->voucher_no }}</strong></div>
            <div style="margin-top:4px;"><span style="color:#6b7280;">Date:</span> <strong>{{ $journalDate }}</strong></div>
            <div style="margin-top:4px;"><span style="color:#6b7280;">Type:</span> <strong>{{ ucfirst($journal->transaction_type ?? '—') }}</strong></div>
        </td>
        <td style="width:50%; padding:8px 10px; background:#f8fafc; border:1px solid #e5e7eb; vertical-align:top;">
            <div style="font-weight:bold; color:#1e3a8a; margin-bottom:6px;">Summary</div>
            <div><span style="color:#6b7280;">Total Debit:</span> <strong>BDT {{ $fmt($totalDebit) }}</strong></div>
            <div style="margin-top:4px;"><span style="color:#6b7280;">Total Credit:</span> <strong>BDT {{ $fmt($totalCredit) }}</strong></div>
            @if($journal->description)
            <div style="margin-top:4px;"><span style="color:#6b7280;">Description:</span> {{ $journal->description }}</div>
            @endif
        </td>
    </tr>
</table>

<table class="data">
    <tr class="group-header">
        <td colspan="5">{{ $journal->voucher_no }} ({{ $journalDate }})</td>
    </tr>
    <thead>
        <tr>
            <th class="center" style="width:30px;">#</th>
            <th>Account Name</th>
            <th class="right" style="width:90px;">Debit</th>
            <th class="right" style="width:90px;">Credit</th>
            <th>Remarks</th>
        </tr>
    </thead>
    <tbody>
        @forelse($journal->details as $i => $detail)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $detail->account?->account_name ?? '—' }}</td>
                <td class="right">{{ floatval($detail->debit) != 0 ? $fmt($detail->debit) : '' }}</td>
                <td class="right">{{ floatval($detail->credit) != 0 ? $fmt($detail->credit) : '' }}</td>
                <td style="color:#6b7280;">{{ $detail->remarks ?? '' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="empty">No line items</td>
            </tr>
        @endforelse
    </tbody>
    @if($journal->details->count() > 0)
    <tfoot>
        <tr>
            <td colspan="2" style="font-weight:bold;">Total</td>
            <td class="right" style="font-weight:bold;">BDT {{ $fmt($totalDebit) }}</td>
            <td class="right" style="font-weight:bold;">BDT {{ $fmt($totalCredit) }}</td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
