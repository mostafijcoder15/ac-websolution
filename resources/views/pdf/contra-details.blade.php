<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contra Voucher - {{ $voucher->voucher_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; padding: 18px 22px; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 6px 8px; font-size: 9px; font-weight: bold; color: #374151; text-align: left; }
        table.data th.right { text-align: right; }
        table.data th.center { text-align: center; }
        table.data td { border: 1px solid #e5e7eb; padding: 5px 8px; font-size: 9px; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }
        table.data tfoot td { background: #eef2ff; border-top: 2px solid #c7d2fe; font-weight: bold; }
        .group-header td { background: #eff6ff !important; color: #1e3a8a; font-weight: bold; font-size: 10px; }
        .muted { color: #6b7280; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
        .info { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9px; }
        .info td { width: 50%; padding: 8px 10px; background: #f8fafc; border: 1px solid #e5e7eb; vertical-align: top; }
        .info .heading { font-weight: bold; color: #1e3a8a; margin-bottom: 6px; }
    </style>
</head>
<body>
    @php
        $fmt = function ($v) { return number_format((float) ($v ?? 0), 2); };
        $voucherDate = \Carbon\Carbon::parse($voucher->voucher_date)->format('d-m-Y');
        $fromName = trim(($voucher->fromAccount?->account_code ? $voucher->fromAccount->account_code . ' - ' : '') . ($voucher->fromAccount?->account_name ?? '-'));
        $toName = trim(($voucher->toAccount?->account_code ? $voucher->toAccount->account_code . ' - ' : '') . ($voucher->toAccount?->account_name ?? '-'));
    @endphp

    @include('pdf._header', [
        'title'    => 'CONTRA VOUCHER DETAILS',
        'subtitle' => $subtitle ?? ($voucher->voucher_no . ' | ' . $voucherDate),
        'generatedAt' => $generatedAt ?? now()->format('d M Y, h:i A'),
    ])

    <table class="info">
        <tr>
            <td>
                <div class="heading">Voucher Information</div>
                <div><span class="muted">Voucher No:</span> <strong>{{ $voucher->voucher_no }}</strong></div>
                <div style="margin-top:4px;"><span class="muted">Date:</span> <strong>{{ $voucherDate }}</strong></div>
                <div style="margin-top:4px;"><span class="muted">Amount:</span> <strong>BDT {{ $fmt($voucher->amount) }}</strong></div>
            </td>
            <td>
                <div class="heading">Transfer Details</div>
                <div><span class="muted">From:</span> <strong>{{ $fromName }}</strong></div>
                <div style="margin-top:4px;"><span class="muted">To:</span> <strong>{{ $toName }}</strong></div>
                @if($voucher->description)
                <div style="margin-top:4px;"><span class="muted">Description:</span> {{ $voucher->description }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="data">
        <tr class="group-header">
            <td colspan="5">Contra Voucher Accounting Details</td>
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
            <tr>
                <td class="center">1</td>
                <td>{{ $toName }}</td>
                <td class="right">{{ $fmt($voucher->amount) }}</td>
                <td class="right"></td>
                <td class="muted">Transfer received (Debit)</td>
            </tr>
            <tr>
                <td class="center">2</td>
                <td>{{ $fromName }}</td>
                <td class="right"></td>
                <td class="right">{{ $fmt($voucher->amount) }}</td>
                <td class="muted">Transfer paid (Credit)</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Total</td>
                <td class="right">BDT {{ $fmt($voucher->amount) }}</td>
                <td class="right">BDT {{ $fmt($voucher->amount) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer-meta">Generated at {{ $generatedAt ?? now()->format('d M Y, h:i A') }}</div>
</body>
</html>
