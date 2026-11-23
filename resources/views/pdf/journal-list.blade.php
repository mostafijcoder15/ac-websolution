@extends('pdf.payroll-report.layout')

@php $fmt = fn($v) => number_format((float) ($v ?? 0), 2); @endphp

@section('title', 'Journal Entries Details')
@section('report_title', 'JOURNAL ENTRIES — DETAILS')
@section('report_subtitle', $subtitle ?? 'All Records')

@section('content')
@if($journals->isEmpty())
    <table class="data">
        <tr><td class="empty">No journal entries found</td></tr>
    </table>
@else
    @foreach($journals as $journal)
        @php
            $journalDate = \Carbon\Carbon::parse($journal->transaction_date)->format('d-m-Y');
        @endphp

        <table class="data" style="margin-bottom: 16px;">
            <tr class="group-header">
                <td colspan="4">
                    {{ $journal->voucher_no }} ({{ $journalDate }})
                    @if($journal->transaction_type)
                        <span style="color:#6b7280; font-weight:normal; margin-left:8px;">
                            — {{ ucfirst($journal->transaction_type) }}
                        </span>
                    @endif
                </td>
            </tr>
            <thead>
                <tr>
                    <th>Account Name</th>
                    <th class="right" style="width:90px;">Debit</th>
                    <th class="right" style="width:90px;">Credit</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($journal->details as $detail)
                    <tr>
                        <td>{{ $detail->account?->account_name ?? '—' }}</td>
                        <td class="right">{{ floatval($detail->debit) != 0 ? $fmt($detail->debit) : '' }}</td>
                        <td class="right">{{ floatval($detail->credit) != 0 ? $fmt($detail->credit) : '' }}</td>
                        <td style="color:#6b7280;">{{ $detail->remarks ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">No line items</td>
                    </tr>
                @endforelse
            </tbody>
            @if($journal->details->count() > 0)
            <tfoot>
                <tr>
                    <td style="font-weight:bold;">Total</td>
                    <td class="right" style="font-weight:bold;">{{ $fmt($journal->total_debit) }}</td>
                    <td class="right" style="font-weight:bold;">{{ $fmt($journal->total_credit) }}</td>
                    <td></td>
                </tr>
            </tfoot>
            @endif
        </table>
    @endforeach

    <table class="data">
        <tfoot>
            <tr>
                <td style="font-weight:bold;">Grand Total ({{ $journals->count() }} journals)</td>
                <td class="right" style="font-weight:bold; width:90px;">BDT {{ $fmt($totalDebit) }}</td>
                <td class="right" style="font-weight:bold; width:90px;">BDT {{ $fmt($totalCredit) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
@endif
@endsection
