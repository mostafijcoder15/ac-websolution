<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Voucher - {{ $voucher->voucher_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }
        .page { padding: 20px 24px; }
        .header { background: #1e3a8a; color: #fff; padding: 16px 20px; margin: -20px -24px 20px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .voucher-no { font-size: 18px; font-weight: bold; }
        .subtitle { font-size: 10px; color: #bfdbfe; margin-top: 4px; }
        .meta { text-align: right; font-size: 9px; color: #bfdbfe; }
        .section-title { font-size: 12px; font-weight: bold; color: #1e3a8a; border-bottom: 2px solid #1e3a8a;
            padding-bottom: 4px; margin: 20px 0 10px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.info td { padding: 4px 8px; }
        table.info .label { font-size: 9px; color: #6b7280; width: 140px; }
        table.info .value { font-size: 10px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 7px 8px; font-size: 9px;
            font-weight: bold; color: #374151; text-align: left; text-transform: uppercase; letter-spacing: 0.5px; }
        table.data td { border: 1px solid #e5e7eb; padding: 6px 8px; font-size: 9px; vertical-align: top; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }
        table.data tfoot td { background: #eff6ff; font-weight: bold; border-top: 2px solid #c7d2fe; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 8px; font-weight: bold; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-partial { background: #ffedd5; color: #9a3412; }
        .totals { text-align: right; margin-top: 8px; font-size: 11px; }
        .totals .row { display: inline-block; margin-left: 20px; }
        .totals .label { color: #6b7280; }
        .totals .amount { font-weight: bold; font-size: 12px; }
        .footer-meta { margin-top: 20px; font-size: 8px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <div class="page">

        <!-- Header -->
        @include('pdf._header', [
            'title'    => 'PURCHASE VOUCHER',
            'subtitle' => $voucher->voucher_no,
        ])

        <!-- Vendor + Payment Info -->
        <div class="section-title">Vendor &amp; Payment Information</div>
        <table class="info">
            <tr>
                <td class="label">Vendor</td>
                <td class="value">{{ $voucher->vendor?->name }} ({{ $voucher->vendor?->country?->name ?? '—' }})</td>
                <td class="label">Payment Type</td>
                <td class="value">{{ $voucher->payment_type }}</td>
            </tr>
            <tr>
                <td class="label">Status</td>
                <td><span class="badge badge-{{ $voucher->status }}">{{ ucfirst($voucher->status) }}</span></td>
                <td class="label">Voucher Date</td>
                <td class="value">{{ \Carbon\Carbon::parse($voucher->voucher_date)->format('d M Y') }}</td>
            </tr>
            <tr>
                <td class="label">Currency</td>
                <td class="value">{{ $voucher->currency }}</td>
                <td class="label">Item Type</td>
                <td class="value">{{ $voucher->item_type }}</td>
            </tr>
            @if($voucher->bank)
            <tr>
                <td class="label">Bank</td>
                <td class="value">{{ $voucher->bank->bank_name }}</td>
                <td class="label">Branch</td>
                <td class="value">{{ $voucher->branch?->name }}</td>
            </tr>
            <tr>
                <td class="label">Account Type</td>
                <td class="value">{{ $voucher->branch?->account_type }} ({{ $voucher->branch?->account_holder_type }})</td>
                <td class="label">Account No</td>
                <td class="value">{{ $voucher->account_no }}</td>
            </tr>
            @elseif($voucher->mobileBank)
            <tr>
                <td class="label">Mobile Banking</td>
                <td class="value">{{ $voucher->mobileBank->bank_name }}</td>
                <td class="label">Account No</td>
                <td class="value">{{ $voucher->mobileAccount?->bank_account_no }} ({{ $voucher->mobileAccount?->account_type }})</td>
            </tr>
            @endif
            @if($voucher->remarks)
            <tr>
                <td class="label">Remarks</td>
                <td colspan="3">{{ $voucher->remarks }}</td>
            </tr>
            @endif
        </table>

        <!-- Items -->
        <div class="section-title">Items / Services</div>
        <table class="data">
            <thead>
                <tr>
                    <th class="center" style="width:35px;">#</th>
                    <th>Service / Item</th>
                    <th class="center">Qty</th>
                    <th class="right">Unit Price</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($voucher->purchaseDetails as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ $item->service?->name ?? '—' }}</td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">BDT {{ number_format($item->unit_price, 2) }}</td>
                    <td class="right" style="font-weight:bold;">BDT {{ number_format($item->total_price, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="center" style="color:#9ca3af; padding:16px;">No items found</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Journal Entries -->
        <div class="section-title">Journal Entries (Dr / Cr)</div>
        <table class="data">
            <thead>
                <tr>
                    <th class="center" style="width:35px;">#</th>
                    <th>Account</th>
                    <th class="right">Debit (BDT)</th>
                    <th class="right">Credit (BDT)</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($journal->details as $j => $detail)
                <tr>
                    <td class="center">{{ $j + 1 }}</td>
                    <td>{{ $detail->account?->account_name ?? '—' }}</td>
                    <td class="right">{{ number_format($detail->debit, 2) }}</td>
                    <td class="right">{{ number_format($detail->credit, 2) }}</td>
                    <td style="color:#6b7280;">{{ $detail->remarks ?? '' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="center" style="color:#9ca3af; padding:16px;">No journal entries</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="font-weight:bold;">Total</td>
                    <td class="right">BDT {{ number_format($totalDebit, 2) }}</td>
                    <td class="right">BDT {{ number_format($totalCredit, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Grand Summary -->
        <div class="totals">
            <div class="row">
                <span class="label">Currency:</span>
                <span class="amount">{{ $voucher->currency }}</span>
            </div>
            <div class="row">
                <span class="label">Exchange Rate:</span>
                <span class="amount">{{ $voucher->exchange_rate ? number_format($voucher->exchange_rate, 4) : '—' }}</span>
            </div>
            <div class="row">
                <span class="label">Total:</span>
                <span class="amount">BDT {{ number_format($voucher->total_amount_bdt, 2) }}</span>
            </div>
        </div>

        <div class="footer-meta">Page generated by purchase voucher module · {{ $generatedAt }}</div>

    </div>
</body>
</html>
