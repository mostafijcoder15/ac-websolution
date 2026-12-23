<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Voucher - {{ $voucher->voucher_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #1f2937; }
        .page { padding: 10px 14px; }
        .section-title { font-size: 10px; font-weight: bold; color: #1e3a8a; border-bottom: 1.5px solid #1e3a8a;
            padding-bottom: 2px; margin: 8px 0 5px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.info td { padding: 1.5px 6px; vertical-align: top; font-size: 8.5px; }
        table.info .label { font-size: 8px; color: #6b7280; width: 85px; }
        table.info .value { font-size: 8.5px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.data th { background: #f3f4f6; border: 1px solid #d1d5db; padding: 4px 6px; font-size: 8px;
            font-weight: bold; color: #374151; text-align: left; text-transform: uppercase; letter-spacing: 0.4px; }
        table.data td { border: 1px solid #e5e7eb; padding: 3px 6px; font-size: 8.5px; vertical-align: top; }
        table.data td.right { text-align: right; }
        table.data td.center { text-align: center; }
        table.data tbody tr:nth-child(even) td { background: #fafafa; }
        table.data tfoot td { background: #eff6ff; font-weight: bold; border-top: 1.5px solid #c7d2fe; }
        .badge { display: inline-block; padding: 1px 7px; border-radius: 9999px; font-size: 7.5px; font-weight: bold; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-partial { background: #ffedd5; color: #9a3412; }
        .summary-wrap { width: 100%; margin-top: 4px; }
        .summary { width: 270px; margin-left: auto; border: 1px solid #e5e7eb; border-radius: 6px; }
        .summary .head { font-size: 9px; font-weight: bold; color: #1e3a8a; padding: 4px 10px; border-bottom: 1px solid #e5e7eb; }
        .summary table { width: 100%; border-collapse: collapse; }
        .summary table td { padding: 3px 10px; font-size: 8.5px; }
        .summary table td.right { text-align: right; font-weight: bold; }
        .summary table tr.total td { border-top: 1px solid #e5e7eb; font-size: 10px; font-weight: bold; padding-top: 5px; padding-bottom: 5px; }
        .sign-row { width: 100%; border-collapse: collapse; margin-top: 26px; }
        .sign-row td { width: 33.33%; padding: 0 10px; text-align: center; font-size: 8px; color: #374151; }
        .sign-line { border-top: 1px solid #6b7280; padding-top: 3px; }
        .footer-meta { margin-top: 8px; font-size: 7.5px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    @php
        $itemCurrency = $voucher->dual_currency_amount !== null ? 'BDT' : $voucher->currency;
        $money = fn ($v) => number_format((float) ($v ?? 0), 2);
        $plain = fn ($v) => rtrim(rtrim(number_format((float) ($v ?? 0), 2, '.', ','), '0'), '.');
    @endphp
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
                <td class="label">Phone</td>
                <td>{{ $voucher->vendor?->phone ?? '—' }}</td>
                <td class="label">Status</td>
                <td><span class="badge badge-{{ $voucher->status }}">{{ ucfirst($voucher->status) }}</span></td>
            </tr>
            <tr>
                <td class="label">Email</td>
                <td>{{ $voucher->vendor?->email ?? '—' }}</td>
                <td class="label">Voucher Date</td>
                <td class="value">{{ \Carbon\Carbon::parse($voucher->voucher_date)->format('d M Y') }}</td>
            </tr>
            <tr>
                <td class="label">Address</td>
                <td>{{ $voucher->vendor?->address ?? '—' }}</td>
                <td class="label">Item Type</td>
                <td class="value">{{ $voucher->item_type }}</td>
            </tr>
            <tr>
                <td class="label">Currency</td>
                <td class="value">{{ $voucher->currency }}</td>
                @if($voucher->dual_currency_amount !== null)
                <td class="label">Dual Currency</td>
                <td class="value">USD {{ $plain($voucher->dual_currency_amount) }} @if($voucher->exchange_rate) &nbsp;|&nbsp; Rate: {{ $plain($voucher->exchange_rate) }} TK @endif</td>
                @else
                <td class="label">Exchange Rate</td>
                <td class="value">{{ $voucher->exchange_rate ? $plain($voucher->exchange_rate) . ' TK' : '—' }}</td>
                @endif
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
                    <th class="center" style="width:30px;">#</th>
                    <th>Service / Item</th>
                    <th class="center" style="width:45px;">Qty</th>
                    <th class="right" style="width:110px;">Unit Price ({{ $itemCurrency }})</th>
                    <th class="right" style="width:110px;">Amount ({{ $itemCurrency }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse($voucher->purchaseDetails as $i => $item)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>
                        {{ $item->service?->name ?? '—' }}
                        @if($item->service?->service_type)
                            - {{ $item->service->service_type }}
                        @endif
                    </td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">{{ $plain($item->unit_price) }}</td>
                    <td class="right" style="font-weight:bold;">{{ $plain($item->total_price) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="center" style="color:#9ca3af; padding:10px;">No items found</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="right">Subtotal ({{ $itemCurrency }})</td>
                    <td class="right">{{ $plain($voucher->total_amount) }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- Journal Entries -->
        <div class="section-title">Journal Entries (Dr / Cr)</div>
        <table class="data">
            <thead>
                <tr>
                    <th class="center" style="width:30px;">#</th>
                    <th>Account</th>
                    <th class="right" style="width:110px;">Debit (BDT)</th>
                    <th class="right" style="width:110px;">Credit (BDT)</th>
                    <th style="width:150px;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($journal->details as $j => $detail)
                <tr>
                    <td class="center">{{ $j + 1 }}</td>
                    <td>{{ $detail->account?->account_name ?? '—' }}</td>
                    <td class="right">{{ $money($detail->debit) }}</td>
                    <td class="right">{{ $money($detail->credit) }}</td>
                    <td style="color:#6b7280;">{{ $detail->remarks ?? '' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="center" style="color:#9ca3af; padding:10px;">No journal entries</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Total</td>
                    <td class="right">BDT {{ $money($totalDebit) }}</td>
                    <td class="right">BDT {{ $money($totalCredit) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Grand Summary -->
        <div class="summary-wrap">
            <div class="summary">
                <div class="head">Voucher Summary</div>
                <table>
                    <tr>
                        <td>Subtotal ({{ $itemCurrency }})</td>
                        <td class="right">{{ $plain($voucher->total_amount) }}</td>
                    </tr>
                    @if($voucher->dual_currency_amount !== null)
                    <tr>
                        <td>Dual Currency Amount</td>
                        <td class="right">USD {{ $plain($voucher->dual_currency_amount) }}</td>
                    </tr>
                    @endif
                    @if($voucher->exchange_rate)
                    <tr>
                        <td>Exchange Rate</td>
                        <td class="right">{{ $plain($voucher->exchange_rate) }} TK</td>
                    </tr>
                    @endif
                    <tr class="total">
                        <td>Total (BDT)</td>
                        <td class="right">BDT {{ $money($voucher->total_amount_bdt) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Signatures -->
        <table class="sign-row">
            <tr>
                <td><div class="sign-line">Prepared By</div></td>
                <td><div class="sign-line">Checked By</div></td>
                <td><div class="sign-line">Approved By</div></td>
            </tr>
        </table>

        <div class="footer-meta">Page generated by purchase voucher module · {{ $generatedAt }}</div>

    </div>
</body>
</html>
