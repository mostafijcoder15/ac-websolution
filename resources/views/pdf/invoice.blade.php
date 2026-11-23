<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Websolutions IT Ltd. - Invoice</title>
    <style>
        /* PDF-optimized styles - table-based layout for maximum stability */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #e2e8f0;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 20px;
            font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
        }

        /* main invoice container */
        .invoice-container {
            max-width: 1100px;
            width: 100%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .invoice-wrapper {
            padding: 28px 30px 32px 30px;
            background: #fff;
        }

        /* ========== HEADER SECTION ========== */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .header-table td {
            vertical-align: top;
            padding: 0;
        }
        .logo-cell {
            width: 120px;
        }

        .company-name {
            font-size: 26px;
            font-weight: 800;
            color: #0b3d91;
            letter-spacing: -0.3px;
            margin-bottom: 4px;
        }
        .tagline {
            font-size: 11px;
            color: #4a627a;
            font-weight: 500;
            margin-bottom: 10px;
            border-left: 3px solid #0b3d91;
            padding-left: 8px;
        }
        .company-details-text {
            font-size: 10px;
            line-height: 1.6;
            color: #2c3e4e;
        }
        .invoice-right-area {
            text-align: right;
        }
        .invoice-badge {
            font-size: 32px;
            font-weight: 800;
            color: #0b3d91;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }
        .invoice-ref {
            font-size: 12px;
            background: #f0f4fa;
            padding: 5px 12px;
            border-radius: 40px;
            display: inline-block;
            font-weight: 600;
            color: #0b3d91;
        }
        .divider {
            height: 3px;
            background: #0b3d91;
            margin: 18px 0 20px 0;
            border-radius: 4px;
        }

        /* info section */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .info-table td {
            padding: 0;
            vertical-align: top;
        }
        .info-card {
            border: 1px solid #e2edf7;
            border-radius: 14px;
            overflow: hidden;
            background: #fefefe;
        }
        .card-header {
            background: #f5f9ff;
            padding: 10px 16px;
            font-weight: 700;
            font-size: 12px;
            color: #0b3d91;
            border-bottom: 1px solid #e0eaf3;
        }
        .card-body {
            padding: 12px 16px;
            font-size: 11px;
            line-height: 1.65;
            color: #1f2f3e;
        }
        .card-body strong {
            font-size: 13px;
            display: block;
            margin-bottom: 5px;
            color: #0a2b5e;
        }
        .detail-row {
            margin-bottom: 6px;
        }
        .detail-label {
            display: inline-block;
            width: 85px;
            font-weight: 600;
            color: #476b8f;
        }
        .status-badge {
            background: #28a745;
            color: white;
            padding: 3px 10px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 700;
            display: inline-block;
        }

        /* summary blocks */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            border-radius: 14px;
            overflow: hidden;
        }
        .summary-table td {
            background: white;
            text-align: center;
            padding: 12px 6px;
            border: 1px solid #e9edf2;
        }
        .summary-title {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #4b6a8b;
            margin-bottom: 6px;
        }
        .summary-amount {
            font-size: 11px;
            font-weight: 800;
        }
        .bg-total td { background: #f5f9ff; }
        .bg-total .summary-amount { color: #0b3d91; }
        .bg-paid td { background: #f0faf4; }
        .bg-paid .summary-amount { color: #198754; }
        .bg-due td { background: #fff8f5; }
        .bg-due .summary-amount { color: #dc3545; }

        /* items table */
        .items-table-wrapper {
            overflow-x: auto;
            margin-bottom: 20px;
            border: 1px solid #e9edf2;
            border-radius: 14px;
        }
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .invoice-table th {
            background: #0b3d91;
            color: white;
            padding: 10px 8px;
            font-weight: 600;
            font-size: 10px;
            text-align: center;
            border-right: 1px solid #2c588f;
        }
        .invoice-table th:last-child {
            border-right: none;
        }
        .invoice-table td {
            padding: 9px 8px;
            border-bottom: 1px solid #eef2f7;
            text-align: center;
            color: #2c3e4e;
        }
        .invoice-table tr:last-child td {
            border-bottom: none;
        }
        .text-left {
            text-align: left !important;
        }
        .text-right {
            text-align: right;
        }

        /* totals panel - RIGHT ALIGNED */
        .totals-outer {
            width: 100%;
            text-align: right;
            margin-bottom: 30px;
        }
        .totals-table {
            width: 320px;
            border-collapse: collapse;
            border: 1px solid #e2edf7;
            border-radius: 16px;
            overflow: hidden;
            display: inline-table;
            text-align: left;
        }
        .totals-table tr td {
            padding: 9px 18px;
            border-bottom: 1px solid #f0f4fa;
            font-size: 11px;
        }
        .totals-table tr td:first-child {
            font-weight: 500;
        }
        .totals-table tr td:last-child {
            text-align: right;
        }
        .totals-table tr.grand-row td {
            background: #f5f9ff;
            font-weight: 800;
            font-size: 13px;
            color: #0b3d91;
            border-bottom: none;
        }

        /* signature area - FIXED: proper table structure with 2 columns */
        .signature-wrapper {
            width: 100%;
            margin: 12px 0 20px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e2edf7;
            border-radius: 16px;
            overflow: hidden;
            background: #fdfdfd;
        }
        .signature-table td {
            width: 50%;
            padding: 22px 18px;
            text-align: center;
            vertical-align: top;
            border-right: 1px solid #e2edf7;
        }
        .signature-table td:last-child {
            border-right: none;
        }
        .sign-line {
            width: 180px;
            height: 1px;
            background: #8ba0bc;
            margin: 18px auto 10px;
        }
        .sign-caption {
            font-size: 11px;
            font-weight: 600;
            color: #2c5a7a;
            letter-spacing: 0.5px;
        }

        /* footer */
        .footer-note {
            text-align: center;
            margin-top: 16px;
        }
        .footer-thanks {
            font-size: 15px;
            font-weight: 700;
            color: #0b3d91;
            margin-bottom: 5px;
            font-style: italic;
        }
        .footer-disclaimer {
            font-size: 9px;
            color: #6c86a3;
        }

        /* PDF PRINT OPTIMIZATION */
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .invoice-container {
                max-width: 100%;
                box-shadow: none;
                border-radius: 0;
            }
            .invoice-wrapper {
                padding: 15px;
            }
            .status-badge {
                background: #28a745 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .invoice-table th {
                background: #0b3d91 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .bg-total td, .bg-paid td, .bg-due td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .totals-table tr.grand-row td {
                background: #f5f9ff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .card-header {
                background: #f5f9ff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .sign-line {
                background: #333 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .company-logo {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

        }

        /* responsive */
        @media (max-width: 700px) {
            .invoice-wrapper {
                padding: 16px;
            }
            .summary-amount {
                font-size: 11px;
            }
            .invoice-badge {
                font-size: 24px;
            }
            .totals-outer {
                text-align: center;
            }
            .totals-table {
                width: 100%;
                max-width: 320px;
            }
            .sign-line {
                width: 120px;
            }
        }
    </style>
</head>
<body>
<div class="invoice-container">
    <div class="invoice-wrapper">

        <!-- HEADER with inline SVG logo - always visible, no broken images -->
        <table class="header-table">
    <tr>
        <!-- LEFT SIDE -->
        <td style="vertical-align: top; width: 70%;">

            <!-- LOGO TOP -->
            <div style="margin-bottom: 12px;">
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('img/logo.png'))) }}" style="width:150px;height:auto;display:block;">
            </div>

            <!-- COMPANY INFO -->
            {{-- <div class="company-name">Websolutions IT Ltd.</div> --}}

            <div class="tagline">
                Your Trusted IT Partner
            </div>

            <div class="company-details-text">
                Shop #49, Anarkoli Super Market (4th Floor), Siddeswari, Dahaka-1217<br>
                +880 1813672677 &nbsp;|&nbsp; websolutioninfo24@gmail.com<br>
                https://websolutionbd.biz
            </div>

        </td>

        <!-- RIGHT SIDE -->
        <td class="invoice-right-area" style="vertical-align: top;">
            <div class="invoice-badge">INVOICE</div>
            <div class="invoice-ref">#{{ $invoice->invoice_no }}</div>
        </td>
    </tr>
</table>

        <div class="divider"></div>

        <!-- BILL TO + INVOICE DETAILS -->
        <table class="info-table">
            <tr>
                <td style="width: 50%; padding-right: 12px;">
                    <div class="info-card">
                        <div class="card-header">Bill To</div>
                        <div class="card-body">
                            <strong>{{ $invoice->client->name }}</strong>
                            {{ $invoice->client->address ?? '' }}<br>
                            Email: {{ $invoice->client->email ?? '' }}<br>
                            Phone: {{ $invoice->client->phone ?? '' }}
                        </div>
                    </div>
                </td>
                <td style="width: 50%;">
                    <div class="info-card">
                        <div class="card-header">Invoice Details</div>
                        <div class="card-body">
                            <div class="detail-row"><span class="detail-label">Invoice Date</span><span>: {{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') }}</span></div>
                            <div class="detail-row"><span class="detail-label">Due Date</span><span>: {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') : '—' }}</span></div>
                            <div class="detail-row"><span class="detail-label">Status</span><span>: {{ $invoice->status }}</span></div>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Summary cards - Total Amount / Paid / Due with Taka symbol -->
        <table class="summary-table">
            <tr>
                <td class="bg-total">
                    <div class="summary-title">Total Amount</div>
                    <div class="summary-amount">{{ $invoice->currency }} {{ number_format($invoice->total_amount ?? 0,2) }}</div>
                </td>
                <td class="bg-paid">
                    <div class="summary-title">Total Paid</div>
                    <div class="summary-amount">{{ $invoice->currency }} {{ number_format($invoice->paid_amount ?? 0,2) }}</div>
                </td>
                <td class="bg-due">
                    <div class="summary-title">Due Amount</div>
                    <div class="summary-amount">{{ $invoice->currency }} {{ number_format($invoice->due_amount ?? 0,2) }}</div>
                </td>
            </tr>
        </table>

        <!-- ITEMS TABLE -->
        <div class="items-table-wrapper">
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th width="7%">SL</th>
                        <th width="48%" class="text-left">Item</th>
                        <th width="10%">Qty</th>
                        <th width="17%">Unit Price ({{ $invoice->currency }})</th>
                        <th width="18%">Amount ({{ $invoice->currency }})</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->itemDetails as $key => $item)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td class="text-left">
                                {{ $item->service->name ?? '-' }}
                                <br>
                                <span style="color:#7e838c;font-weight:600;">
                                    {{ $item->remarks ?? '-' }}
                                </span>
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td class="text-right">{{ number_format($item->unit_price,2) }}</td>
                            <td class="text-right">{{ number_format($item->total_price,2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Total breakdown - RIGHT ALIGNED with Taka symbol -->
        <div class="totals-outer">
            <table class="totals-table">
                <tr>
                    <td>Sub Total</td>
                    <td> {{ number_format($invoice->subtotal ?? 0,2) }}</td>
                </tr>
                @if(($invoice->vat_percent ?? 0) > 0)
                    <tr>
                        <td>
                            VAT ({{ number_format($invoice->vat_percent, 2) }}%)
                        </td>
                        <td>
                            {{ number_format($invoice->vat ?? 0, 2) }}
                        </td>
                    </tr>
                @endif

                @if(($invoice->discount ?? 0) > 0)
                    <tr>
                        <td>Discount</td>
                        <td>
                            {{ number_format($invoice->discount ?? 0, 2) }}
                        </td>
                    </tr>
                @endif
                <tr class="grand-row">
                    <td><strong>Grand Total</strong></td>
                    <td><strong>{{ $invoice->currency }} {{ number_format($invoice->total_amount ?? 0,2) }}</strong></td>
                </tr>
            </table>
        </div>

        <!-- SIGNATURE SECTION - FIXED: proper 2-column table that won't break -->
        <div class="signature-wrapper">
            <table class="signature-table">
                <tr>
                    <td>
                        <div class="sign-line"></div>
                        <div class="sign-caption">Customer Signature</div>
                    </td>
                    <td>
                        <div class="sign-line"></div>
                        <div class="sign-caption">Authorized Signature</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- FOOTER -->
        <div class="footer-note">
            <div class="footer-thanks">Thank you for your business!</div>
            {{-- <div class="footer-disclaimer">This is a computer generated invoice. No signature required.</div> --}}
        </div>

    </div>
</div>


</body>
</html>
