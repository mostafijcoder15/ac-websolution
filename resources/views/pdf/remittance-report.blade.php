<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Remittance Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; padding: 18px 22px; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1e3a8a; color: #fff; border: 1px solid #1e3a8a; padding: 7px 8px; font-size: 9px; font-weight: bold; text-align: left; }
        table.data th.right, table.data th.center { text-align: center; }
        table.data th.right { text-align: right; }
        table.data td { border: 1px solid #e5e7eb; padding: 5px 8px; font-size: 9px; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data td.total { background: #f9fafb; font-weight: bold; }
        table.data tfoot td { background: #1e3a8a; color: #fff; font-weight: bold; border-color: #1e3a8a; }
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
        .c-green { color: #15803d; font-weight: bold; }
        .summary { margin-bottom: 10px; font-size: 9px; color: #374151; }
        .summary span { display: inline-block; margin-right: 14px; }
    </style>
</head>
<body>

    @include('pdf._header', [
        'title' => 'REMITTANCE REPORT',
        'subtitle' => $subtitle ?? '',
        'generatedAt' => $generatedAt ?? now()->format('d M Y, h:i A'),
    ])

    <div class="summary">
        <span><strong>Bank Total:</strong> {{ number_format($bankTotal ?? 0, 2) }}</span>
        <span><strong>Mobile Wallet Total:</strong> {{ number_format($mobileTotal ?? 0, 2) }}</span>
        <span><strong>Grand Total:</strong> {{ number_format($grandTotal ?? 0, 2) }}</span>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:11%;">Date</th>
                <th style="width:12%;">Invoice No</th>
                <th style="width:18%;">Client</th>
                <th class="center" style="width:12%;">Channel</th>
                <th style="width:32%;">Bank / Mobile Details</th>
                <th class="right" style="width:15%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($row->payment_date)->format('d-m-Y') }}</td>
                    <td>{{ $row->invoice_no }}</td>
                    <td>{{ $row->client_name }}</td>
                    <td class="center">{{ $row->mobile_bank_id ? 'Mobile Wallet' : 'Bank' }}</td>
                    <td>
                        @if($row->mobile_bank_id)
                            {{ optional($row->mobileBank)->bank_name ?? '-' }} |
                            {{ optional($row->mobileAccount)->bank_account_no ?? '-' }} |
                            {{ $row->mobile_account_no ?? '-' }}
                        @else
                            {{ optional($row->bank)->bank_name ?? '-' }} |
                            {{ optional($row->branch)->name ?? '-' }} |
                            {{ $row->account_no ?? '-' }}
                        @endif
                    </td>
                    <td class="right c-green">{{ number_format($row->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No remittance found</td></tr>
            @endforelse
        </tbody>
        @if(count($rows) > 0)
        <tfoot>
            <tr>
                <td class="right" colspan="5">Grand Total</td>
                <td class="right">{{ number_format($grandTotal, 2) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer-meta">Generated at {{ $generatedAt }}</div>
</body>
</html>
