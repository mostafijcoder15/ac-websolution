<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice Wise Items Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; padding: 18px 22px; }

        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 6px 8px; font-size: 9px; font-weight: bold; color: #374151; text-align: left; }
        table.data th.right { text-align: right; }
        table.data th.center { text-align: center; }
        table.data td { border: 1px solid #e5e7eb; padding: 5px 8px; font-size: 9px; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }
        table.data tfoot td { background: #eff6ff; border-top: 2px solid #c7d2fe; font-weight: bold; }

        .invoice-head {
            background: #1e3a8a;
            color: #fff;
            padding: 7px 10px;
            border-radius: 4px 4px 0 0;
            font-size: 11px;
            font-weight: bold;
            margin-top: 10px;
        }
        .invoice-head .meta { float: right; font-weight: normal; color: #bfdbfe; font-size: 9px; }
        .invoice-desc {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-top: none;
            padding: 6px 10px;
            font-size: 9px;
            color: #374151;
        }
        .invoice-desc .label { font-weight: bold; color: #1e3a8a; margin-right: 4px; }
        .invoice-wrap { page-break-inside: avoid; margin-bottom: 6px; }
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
        .grand {
            margin-top: 10px;
            background: #eff6ff;
            border: 1px solid #c7d2fe;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .grand .right { float: right; color: #15803d; }
    </style>
</head>
<body>

    @include('pdf._header', [
        'title' => 'INVOICE WISE ITEMS REPORT',
        'subtitle' => $subtitle ?? '',
        'generatedAt' => $generatedAt ?? now()->format('d M Y, h:i A'),
    ])

    @forelse($groups as $group)
        <div class="invoice-wrap">
            <div class="invoice-head">
                {{ $group['invoice_no'] }} ({{ $group['client_name'] }})
                <span class="meta">
                    {{ \Carbon\Carbon::parse($group['invoice_date'])->format('d-m-Y') }}
                    · {{ strtoupper($group['currency'] ?? 'BDT') }}
                    · {{ ucfirst($group['status'] ?? '') }}
                </span>
            </div>
            @if(!empty($group['description']))
                <div class="invoice-desc">
                    <span class="label">Description:</span>{{ $group['description'] }}
                </div>
            @endif
            <table class="data">
                <thead>
                    <tr>
                        <th style="width:22%;">Category</th>
                        <th style="width:30%;">Items</th>
                        <th class="center" style="width:10%;">Qty</th>
                        <th style="width:22%;">Remarks</th>
                        <th class="right" style="width:16%;">Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($group['items'] as $item)
                        <tr>
                            <td>{{ $item['category'] }}</td>
                            <td>{{ $item['item'] }}</td>
                            <td class="center">{{ rtrim(rtrim(number_format($item['quantity'], 2, '.', ''), '0'), '.') }}</td>
                            <td style="color:#6b7280;">{{ $item['remarks'] ?: '—' }}</td>
                            <td class="right">{{ number_format($item['total_amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="right">Sub Total</td>
                        <td class="right">{{ $group['currency'] ?? 'BDT' }} {{ number_format($group['sub_total'], 2) }}</td>
                    </tr>
                    @if(($group['vat'] ?? 0) > 0)
                        <tr>
                            <td colspan="4" class="right">VAT</td>
                            <td class="right">{{ $group['currency'] ?? 'BDT' }} {{ number_format($group['vat'], 2) }}</td>
                        </tr>
                    @endif
                    @if(($group['discount'] ?? 0) > 0)
                        <tr>
                            <td colspan="4" class="right">Discount</td>
                            <td class="right">{{ $group['currency'] ?? 'BDT' }} {{ number_format($group['discount'], 2) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="4" class="right">Grand Total</td>
                        <td class="right">{{ $group['currency'] ?? 'BDT' }} {{ number_format($group['grand_total'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @empty
        <table class="data">
            <tr><td class="empty">No records found</td></tr>
        </table>
    @endforelse

    @if($groups->count() > 0)
        <div class="grand">
            Grand Total
            <span class="right">{{ number_format($grandTotal, 2) }}</span>
        </div>
    @endif

    <div class="footer-meta">
        Total {{ $groups->count() }} invoices · Generated at {{ $generatedAt }}
    </div>
</body>
</html>
