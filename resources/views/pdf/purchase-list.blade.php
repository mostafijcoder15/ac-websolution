<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase Voucher List</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; padding: 18px 22px; }

        .header { background: #1e3a8a; color: #fff; padding: 14px 18px; border-radius: 6px; margin-bottom: 12px; }
        .header table { width: 100%; border-collapse: collapse; }
        .header .title { font-size: 16px; font-weight: bold; }
        .header .subtitle { color: #bfdbfe; font-size: 9px; margin-top: 3px; }
        .header .meta { text-align: right; font-size: 9px; color: #bfdbfe; }

        .filters { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 12px; margin-bottom: 12px; font-size: 9px; color: #4b5563; }
        .filters strong { color: #111827; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 6px 8px; font-size: 9px; font-weight: bold; color: #374151; text-align: left; }
        table.data th.right { text-align: right; }
        table.data th.center { text-align: center; }
        table.data td { border: 1px solid #e5e7eb; padding: 5px 8px; font-size: 9px; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }
        table.data tfoot td { background: #eef2ff; border-top: 2px solid #c7d2fe; font-weight: bold; }

        .badge { display: inline-block; padding: 1px 8px; border-radius: 9999px; font-size: 8px; font-weight: bold; }
        .badge-pending { background: #f3e8ff; color: #7e22ce; }
        .badge-paid { background: #dcfce7; color: #15803d; }
        .badge-partial { background: #d1fae5; color: #065f46; }

        .c-red { color: #dc2626; }
        .muted { color: #6b7280; font-size: 8px; }
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <!-- Company Header -->
    @include('pdf._header', ['title' => 'PURCHASE VOUCHER LIST', 'subtitle' => $subtitle ?? 'All Records'])

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:30px;">#</th>
                <th>Purchase No</th>
                <th>Vendor</th>
                <th>Date</th>
                <th class="center">Items</th>
                <th class="right">Total</th>
                <th class="center">Status</th>
                <th>Payment Type</th>
            </tr>
        </thead>
        <tbody>
            @forelse($vouchers as $i => $v)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td style="font-weight:bold;">{{ $v->voucher_no }}</td>
                    <td>{{ $v->vendor?->name ?? '—' }}</td>
                    <td>{{ \Carbon\Carbon::parse($v->voucher_date)->format('d-m-Y') }}</td>
                    <td class="center">{{ $v->purchaseDetails->count() }}</td>
                    <td class="right">
                        {{ $v->currency }} {{ number_format($v->dual_currency_amount ?? $v->total_amount, 2) }}
                        @if($v->currency === 'USD')
                            <div class="muted">BDT {{ number_format($v->total_amount_bdt, 2) }}</div>
                            @if($v->exchange_rate)
                                <div class="muted">Rate: {{ rtrim(rtrim(number_format($v->exchange_rate, 2, '.', ''), '0'), '.') }}</div>
                            @endif
                        @endif
                    </td>
                    <td class="center">
                        <span class="badge badge-{{ $v->status }}">{{ ucfirst($v->status) }}</span>
                    </td>
                    <td>{{ $v->payment_type ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">No records found</td></tr>
            @endforelse
        </tbody>
        @if($vouchers->count() > 0)
        <tfoot>
            <tr>
                <td colspan="5">Grand Total</td>
                <td class="right">BDT {{ number_format($grandTotalBdt, 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer-meta">Total {{ $vouchers->count() }} vouchers · Generated at {{ $generatedAt }}</div>
</body>
</html>
