@extends('pdf.payroll-report.layout')

@php $fmt = fn($v) => number_format((float) ($v ?? 0), 2); @endphp

@section('title', 'Freelancer Payment Report')
@section('report_title', 'FREELANCER PAYMENT REPORT')
@section('report_subtitle', $subtitle ?? 'All Records')

@section('content')
@if($journals->isEmpty())
    <table class="data">
        <tr><td class="empty">No freelancer payments found</td></tr>
    </table>
@else
    <table class="data">
        <thead>
            <tr>
                <th style="width:110px;">Journal No</th>
                <th style="width:90px;">Date</th>
                <th>Freelancer</th>
                <th>Description</th>
                <th class="right" style="width:110px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($journals as $journal)
                <tr>
                    <td>{{ $journal->voucher_no }}</td>
                    <td>{{ $journal->transaction_date ? \Carbon\Carbon::parse($journal->transaction_date)->format('d-m-Y') : '—' }}</td>
                    <td>{{ $journal->freelancer?->name ?? '—' }}</td>
                    <td style="color:#6b7280;">{{ $journal->description ?? '' }}</td>
                    <td class="right">{{ $fmt($journal->total_debit) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="font-weight:bold;">Grand Total ({{ $journals->count() }} payments)</td>
                <td class="right" style="font-weight:bold;">BDT {{ $fmt($totalDebit) }}</td>
            </tr>
        </tfoot>
    </table>
@endif
@endsection
