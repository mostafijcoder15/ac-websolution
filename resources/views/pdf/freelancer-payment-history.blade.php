@extends('pdf.payroll-report.layout')

@php $fmt = fn($v) => number_format((float) ($v ?? 0), 2); @endphp

@section('title', 'Freelancer Payment History — ' . $freelancer->name)
@section('report_title', 'FREELANCER PAYMENT HISTORY')
@section('report_subtitle', $freelancer->name . ($freelancer->phone ? ' | ' . $freelancer->phone : '') . ' | ' . $journals->count() . ' payments')

@section('content')
<table style="width:100%; border-collapse:collapse; margin-bottom:14px; font-size:9px;">
    <tr>
        <td style="width:50%; padding:8px 10px; background:#f8fafc; border:1px solid #e5e7eb; vertical-align:top;">
            <div style="font-weight:bold; color:#1e3a8a; margin-bottom:6px;">Freelancer Information</div>
            <div><span style="color:#6b7280;">Name:</span> <strong>{{ $freelancer->name }}</strong></div>
            @if($freelancer->phone)
            <div style="margin-top:4px;"><span style="color:#6b7280;">Phone:</span> {{ $freelancer->phone }}</div>
            @endif
            @if($freelancer->email)
            <div style="margin-top:4px;"><span style="color:#6b7280;">Email:</span> {{ $freelancer->email }}</div>
            @endif
            @if($freelancer->project_name)
            <div style="margin-top:4px;"><span style="color:#6b7280;">Project:</span> {{ $freelancer->project_name }}</div>
            @endif
        </td>
        <td style="width:50%; padding:8px 10px; background:#f8fafc; border:1px solid #e5e7eb; vertical-align:top;">
            <div style="font-weight:bold; color:#1e3a8a; margin-bottom:6px;">Summary</div>
            <div><span style="color:#6b7280;">Total Payments:</span> <strong>{{ $journals->count() }}</strong></div>
            <div style="margin-top:4px;"><span style="color:#6b7280;">Total Debit:</span> <strong>BDT {{ $fmt($totalDebit) }}</strong></div>
            <div style="margin-top:4px;"><span style="color:#6b7280;">Total Credit:</span> <strong>BDT {{ $fmt($totalCredit) }}</strong></div>
        </td>
    </tr>
</table>

@if($journals->isEmpty())
    <table class="data">
        <tr><td class="empty">No payments found for this freelancer</td></tr>
    </table>
@else
    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:28px;">#</th>
                <th>Account</th>
                <th class="right" style="width:90px;">Debit</th>
                <th class="right" style="width:90px;">Credit</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($journals as $journal)
                @php
                    $journalDate = $journal->transaction_date ? \Carbon\Carbon::parse($journal->transaction_date)->format('d-m-Y') : '—';
                    $jDebit = $journal->details->sum('debit');
                    $jCredit = $journal->details->sum('credit');
                @endphp
                <tr class="group-header">
                    <td colspan="5">
                        {{ $journal->voucher_no }} ({{ $journalDate }})
                        @if($journal->description)
                            <span style="font-weight:normal; color:#6b7280;"> — {{ $journal->description }}</span>
                        @endif
                    </td>
                </tr>
                @foreach($journal->details as $i => $detail)
                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td>{{ $detail->account ? $detail->account->account_code . ' - ' . $detail->account->account_name : '—' }}</td>
                        <td class="right">{{ $fmt($detail->debit) }}</td>
                        <td class="right">{{ $fmt($detail->credit) }}</td>
                        <td style="color:#6b7280;">{{ $detail->remarks ?? '' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" style="text-align:right; font-weight:bold;">Subtotal</td>
                    <td class="right" style="font-weight:bold;">{{ $fmt($jDebit) }}</td>
                    <td class="right" style="font-weight:bold;">{{ $fmt($jCredit) }}</td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="font-weight:bold;">Grand Total ({{ $journals->count() }} payments)</td>
                <td class="right" style="font-weight:bold;">BDT {{ $fmt($totalDebit) }}</td>
                <td class="right" style="font-weight:bold;">BDT {{ $fmt($totalCredit) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
@endif
@endsection
