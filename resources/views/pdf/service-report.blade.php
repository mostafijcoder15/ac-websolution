<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Items Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; padding: 18px 22px; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1e3a8a; color: #fff; border: 1px solid #1e3a8a; padding: 7px 8px; font-size: 9px; font-weight: bold; text-align: left; }
        table.data th.right { text-align: right; }
        table.data td { border: 1px solid #e5e7eb; padding: 5px 8px; font-size: 9px; }
        table.data td.right { text-align: right; }
        table.data td.category { background: #eff6ff; font-weight: bold; color: #1e3a8a; }
        table.data td.item { padding-left: 22px; }
        table.data td.cat-total { background: #f9fafb; font-weight: bold; }
        table.data tfoot td { background: #1e3a8a; color: #fff; font-weight: bold; border-color: #1e3a8a; }
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
        .c-green { color: #15803d; font-weight: bold; }
    </style>
</head>
<body>

    @include('pdf._header', [
        'title' => 'ITEMS REPORT',
        'subtitle' => $subtitle ?? '',
        'generatedAt' => $generatedAt ?? now()->format('d M Y, h:i A'),
    ])

    <table class="data">
        <thead>
            <tr>
                <th style="width:70%;">Category / Item</th>
                <th class="right" style="width:30%;">Total Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($groups as $group)
                <tr>
                    <td class="category" colspan="2">{{ $group['category'] }}</td>
                </tr>
                @foreach($group['items'] as $item)
                    <tr>
                        <td class="item">
                            {{ $item['item'] }}@if(!empty($item['service_type'])) ({{ $item['service_type'] }})@endif
                        </td>
                        <td class="right c-green">{{ number_format($item['total_amount'], 2) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="cat-total right">{{ $group['category'] }} Total</td>
                    <td class="cat-total right">{{ number_format($group['category_total'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="empty">No records found</td></tr>
            @endforelse
        </tbody>
        @if(count($groups) > 0)
        <tfoot>
            <tr>
                <td class="right">Grand Total</td>
                <td class="right">{{ number_format($grandTotal, 2) }}</td>
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer-meta">Generated at {{ $generatedAt }}</div>
</body>
</html>
