<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contra Voucher List</title>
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
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .muted { color: #6b7280; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    @include('pdf._header', [
        'title'    => 'CONTRA VOUCHERS REPORT',
        'subtitle' => $subtitle ?? 'All Records',
        'generatedAt' => $generatedAt ?? now()->format('d M Y, h:i A'),
    ])

    @php $fmt = function ($v) { return number_format((float) ($v ?? 0), 2); }; @endphp

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:30px;">#</th>
                <th>Voucher No</th>
                <th>Date</th>
                <th>From Account</th>
                <th>To Account</th>
                <th class="right" style="width:90px;">Amount</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            @forelse($vouchers as $i => $voucher)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ $voucher->voucher_no }}</td>
                    <td>{{ \Carbon\Carbon::parse($voucher->voucher_date)->format('d-m-Y') }}</td>
                    <td>{{ $voucher->fromAccount?->account_name ?? '-' }}</td>
                    <td>{{ $voucher->toAccount?->account_name ?? '-' }}</td>
                    <td class="right">{{ $fmt($voucher->amount) }}</td>
                    <td class="muted">{{ $voucher->description ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">No contra vouchers found</td>
                </tr>
            @endforelse
        </tbody>
        @if($vouchers->count() > 0)
        <tfoot>
            <tr>
                <td colspan="5">Grand Total ({{ $vouchers->count() }} vouchers)</td>
                <td class="right">BDT {{ $fmt($totalAmount) }}</td>
                <td></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer-meta">Generated at {{ $generatedAt ?? now()->format('d M Y, h:i A') }}</div>
</body>
</html>
