<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Client Outstanding Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; padding: 22px; }
        .header { background: #1e3a8a; color: #fff; padding: 14px 18px; border-radius: 6px; margin-bottom: 14px; }
        .header table { width: 100%; border-collapse: collapse; }
        table.summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.summary td { border-radius: 6px; padding: 12px 14px; font-size: 11px; }
        table.summary .s-total { background: #f9fafb; border: 1px solid #e5e7eb; }
        table.summary .s-paid  { background: #f0fdf4; border: 1px solid #bbf7d0; }
        table.summary .s-due   { background: #fef2f2; border: 1px solid #fecaca; }
        .s-label { font-size: 9px; margin-bottom: 4px; display: block; }
        .s-amount { font-size: 13px; font-weight: bold; display: block; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 6px 8px; font-size: 9px; font-weight: bold; color: #374151; text-align: left; }
        table.data th.right { text-align: right; }
        table.data th.center { text-align: center; }
        table.data td { border: 1px solid #e5e7eb; padding: 5px 8px; font-size: 9px; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }
        table.data tr.due-row td { background: #fff5f5; }
        table.data tfoot td { background: #f3f4f6; border-top: 2px solid #d1d5db; font-weight: bold; }
        .c-red { color: #dc2626; }
        .c-green { color: #15803d; }
        .c-gray { color: #6b7280; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 8px; font-weight: bold; }
        .empty { text-align: center; color: #9ca3af; padding: 20px !important; }
        .footer-meta { margin-top: 10px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <!-- Company Header -->
    <div class="header">
        <table>
            <tr>
                <td style="width:60%; vertical-align:top;">
                    <div style="font-size:18px; font-weight:bold; color:#ffffff;">CLIENT OUTSTANDING REPORT</div>
                    <div style="font-size:10px; color:#bfdbfe; margin-top:4px;">Accounts Receivable Summary</div>
                    <div style="font-size:8px; color:#93c5fd; margin-top:8px;">Generated: {{ $generatedAt }}</div>
                </td>
                <td style="width:40%; text-align:right; vertical-align:top;">
                    <div style="font-size:13px; font-weight:bold; color:#ffffff;">Websolutions IT Ltd.</div>
                    <div style="font-size:9px; color:#bfdbfe; margin-top:3px;">
                        Siddeswari, Dhaka-1217<br>
                        websolutioninfo24@gmail.com
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Summary Cards — table layout for dompdf -->
    <table class="summary">
        <tr>
            <td class="s-total">
                <div class="s-label c-gray">Total Invoice Amount</div>
                <div class="s-amount">BDT {{ number_format($summary['total_invoice_amount'], 2) }}</div>
            </td>
            <td class="s-paid">
                <div class="s-label c-green">Paid</div>
                <div class="s-amount c-green">BDT {{ number_format($summary['total_paid_amount'], 2) }}</div>
            </td>
            <td class="s-due">
                <div class="s-label c-red">Due Amount</div>
                <div class="s-amount c-red">BDT {{ number_format($summary['total_due_amount'], 2) }}</div>
            </td>
        </tr>
    </table>

    <!-- Filters hint -->
    <table style="width:100%; margin-bottom:10px; font-size:9px; color:#6b7280;">
        <tr>
            <td>
                <strong style="color:#111827;">Filters:</strong>
                Client: <strong>{{ $clientName ?? 'All Clients' }}</strong> |
                Search: <strong>{{ $filters['search'] ?? '—' }}</strong>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:30px;">#</th>
                <th>Client</th>
                <th>Type</th>
                <th>Email</th>
                <th>Phone</th>
                <th class="right">Total Invoice</th>
                <th class="right">Paid</th>
                <th class="right">Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr class="{{ $row['total_due'] > 0 ? 'due-row' : '' }}">
                    <td class="center">{{ $index + 1 }}</td>
                    <td style="font-weight:bold;">{{ $row['name'] }}</td>
                    <td>{{ $row['client_type'] }}</td>
                    <td>{{ $row['email'] ?? '—' }}</td>
                    <td>{{ $row['phone'] ?? '—' }}</td>
                    <td class="right">BDT {{ number_format($row['total_invoice'], 2) }}</td>
                    <td class="right c-green">BDT {{ number_format($row['total_paid'], 2) }}</td>
                    <td class="right c-red" style="font-weight:bold;">BDT {{ number_format($row['total_due'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">No records found</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="font-weight:bold;">Grand Total</td>
                <td class="right" style="font-weight:bold;">BDT {{ number_format($summary['total_invoice_amount'], 2) }}</td>
                <td class="right c-green" style="font-weight:bold;">BDT {{ number_format($summary['total_paid_amount'], 2) }}</td>
                <td class="right c-red" style="font-weight:bold;">BDT {{ number_format($summary['total_due_amount'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer-meta">Page generated by client outstanding module · {{ $generatedAt }}</div>
</body>
</html>
