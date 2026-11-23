<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Client Invoices</title>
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
        table.data tfoot td { background: #eff6ff; border-top: 2px solid #c7d2fe; font-weight: bold; }

        .badge { display: inline-block; padding: 1px 8px; border-radius: 9999px; font-size: 8px; font-weight: bold; }
        .badge-draft    { background: #e0e7ff; color: #4338ca; }
        .badge-sent     { background: #dbeafe; color: #1d4ed8; }
        .badge-approved { background: #dcfce7; color: #15803d; }
        .badge-partial  { background: #fef9c3; color: #a16207; }
        .badge-paid     { background: #dcfce7; color: #15803d; }
        .badge-overdue  { background: #fee2e2; color: #dc2626; }
        .badge-cancelled{ background: #fee2e2; color: #991b1b; }

        .c-green { color: #15803d; }
        .c-red   { color: #dc2626; }
        .muted   { color: #6b7280; font-size: 8px; }
        .empty   { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 12px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>

    <!-- Company Header -->
    @include('pdf._header', [
        'title'    => 'CLIENT INVOICES',
        'subtitle' => $client->name,
    ])

    <!-- Client Info -->
    <div class="filters">
        <strong>{{ $client->name }}</strong>
        @if($client->attention) &nbsp;·&nbsp; ATTN: {{ $client->attention }} @endif
        @if($client->email) &nbsp;·&nbsp; {{ $client->email }} @endif
        @if($client->phone) &nbsp;·&nbsp; {{ $client->phone }} @endif
        @if($client->address) <br>{{ $client->address }} @endif
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:30px;">#</th>
                <th>Invoice No</th>
                <th>Date</th>
                <th class="right">Total</th>
                <th class="right">Paid</th>
                <th class="right">Balance</th>
                <th class="center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $row)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td style="font-weight:bold;">{{ $row['invoice_no'] }}</td>
                    <td>{{ \Carbon\Carbon::parse($row['invoice_date'])->format('d-m-Y') }}</td>
                    <td class="right">{{ $row['currency'] }} {{ number_format($row['total_amount'], 2) }}</td>
                    <td class="right c-green">{{ $row['currency'] }} {{ number_format($row['paid_amount'], 2) }}</td>
                    <td class="right c-red" style="font-weight:bold;">{{ $row['currency'] }} {{ number_format($row['balance'], 2) }}</td>
                    <td class="center">
                        @php
                            $rowStatus = strtolower($row['status'] ?? '');
                            $rowStatusLabel = $rowStatus === 'draft' ? 'Awaiting for Approve' : ucfirst($row['status'] ?? '-');
                        @endphp
                        <span class="badge badge-{{ $rowStatus }}">{{ $rowStatusLabel }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No invoices found</td></tr>
            @endforelse
        </tbody>
        @if(count($rows) > 0)
        <tfoot>
            <tr>
                <td colspan="3">Grand Total</td>
                <td class="right">BDT {{ number_format($totals['total'], 2) }}</td>
                <td class="right c-green">BDT {{ number_format($totals['paid'], 2) }}</td>
                <td class="right c-red">BDT {{ number_format($totals['due'], 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer-meta">Total {{ count($rows) }} invoices · Generated at {{ $generatedAt }}</div>
</body>
</html>
