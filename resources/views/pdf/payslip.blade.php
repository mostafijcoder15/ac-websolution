<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ $detail->employee->name }}</title>
    <style>
        @page {
            margin: 0;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1f2937;
            padding: 24px;
        }
        .card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
        }

        /* Header */
        .header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 22px 30px;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .header .title {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .header .subtitle {
            color: #bfdbfe;
            font-size: 11px;
            margin-top: 4px;
        }
        .header .company {
            font-size: 16px;
            font-weight: bold;
            text-align: right;
        }
        .header .company-line {
            color: #bfdbfe;
            font-size: 11px;
            text-align: right;
            margin-top: 2px;
        }
        .header .company-email {
            color: #bfdbfe;
            font-size: 9px;
            text-align: right;
            margin-top: 2px;
        }

        /* Employee Info */
        .emp-info {
            background-color: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
            padding: 18px 30px;
        }
        .emp-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .emp-info td {
            width: 25%;
            padding: 6px 8px 6px 0;
            vertical-align: top;
        }
        .label-xs {
            font-size: 9px;
            color: #9ca3af;
            margin-bottom: 2px;
        }
        .value-sm {
            font-size: 11px;
            font-weight: 600;
            color: #1f2937;
        }
        .value-mono {
            font-size: 11px;
            font-weight: 600;
            color: #1d4ed8;
            font-family: 'DejaVu Sans Mono', monospace;
        }
        .badge {
            display: inline-block;
            font-size: 9px;
            padding: 2px 8px;
            border-radius: 9999px;
            font-weight: 600;
            text-transform: capitalize;
        }
        .badge-paid {
            background-color: #ecfdf5;
            color: #047857;
        }
        .badge-unpaid {
            background-color: #fffbeb;
            color: #b45309;
        }

        /* Attendance Summary */
        .attendance {
            background-color: #eff6ff;
            border-bottom: 1px solid #e5e7eb;
            padding: 14px 30px;
        }
        .attendance-title {
            font-size: 9px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .attendance table {
            width: 100%;
            border-collapse: collapse;
        }
        .attendance td {
            width: 16.66%;
            text-align: center;
            padding: 4px;
        }
        .att-value {
            font-size: 15px;
            font-weight: bold;
            color: #1f2937;
        }
        .att-label {
            font-size: 9px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .text-green { color: #16a34a; }
        .text-red { color: #dc2626; }
        .text-blue { color: #2563eb; }
        .text-purple { color: #9333ea; }
        .text-orange { color: #f97316; }
        .text-gray { color: #9ca3af; }

        /* Earnings & Deductions */
        .earn-ded {
            padding: 18px 30px;
        }
        .earn-ded table {
            width: 100%;
            border-collapse: collapse;
        }
        .earn-ded > table > tr > td {
            width: 50%;
            vertical-align: top;
            padding-right: 20px;
        }
        .section-title {
            font-size: 9px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .line-table {
            width: 100%;
            border-collapse: collapse;
        }
        .line-table td {
            padding: 4px 0;
            font-size: 11px;
        }
        .line-label {
            color: #4b5563;
        }
        .line-value {
            text-align: right;
            font-weight: 500;
            color: #1f2937;
        }
        .total-row td {
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            font-weight: bold;
            font-size: 11px;
        }
        .total-earn { color: #1e3a8a; }
        .total-ded { color: #b91c1c; }
        .ded-value-pos { color: #dc2626; }
        .ded-value-zero { color: #9ca3af; }

        /* Net Salary */
        .net-salary {
            margin: 0 30px 18px 30px;
            background-color: #1e3a8a;
            color: #ffffff;
            border-radius: 10px;
            padding: 16px 22px;
        }
        .net-salary table {
            width: 100%;
            border-collapse: collapse;
        }
        .net-salary-label {
            color: #bfdbfe;
            font-size: 11px;
        }
        .net-salary-sub {
            color: #bfdbfe;
            font-size: 9px;
            margin-top: 2px;
        }
        .net-salary-amount {
            text-align: right;
            font-size: 24px;
            font-weight: bold;
        }

        /* Payment Info */
        .payment-info {
            margin: 0 30px 18px 30px;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            padding: 14px 22px;
        }
        .payment-info-title {
            font-size: 9px;
            font-weight: 600;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .payment-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .payment-info td {
            width: 25%;
            padding: 4px 8px 4px 0;
            vertical-align: top;
            font-size: 11px;
        }

        /* Footer */
        .footer {
            border-top: 1px solid #e5e7eb;
            padding: 16px 30px 20px 30px;
        }
        .footer table {
            width: 100%;
            border-collapse: collapse;
        }
        .footer-note {
            font-size: 9px;
            color: #9ca3af;
        }
        .signature-box {
            width: 150px;
            border-top: 1px solid #9ca3af;
            padding-top: 4px;
            margin-left: auto;
            text-align: center;
        }
        .signature-label {
            font-size: 9px;
            color: #9ca3af;
        }
    </style>
</head>
<body>

    <div class="card">

        <!-- Header -->
        <div class="header">
            <table>
                <tr>
                    <td style="width: 50%;">
                        <div class="title">PAYSLIP</div>
                        <div class="subtitle">{{ $monthLabel }}</div>
                    </td>
                    <td style="width: 50%;">
                        <div class="company">WebSolution IT Limited</div>
                        <div class="company-line">Siddeswari, Dhaka-1217</div>
                        <div class="company-email">websolutioninfo24@gmail.com</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Employee Info -->
        <div class="emp-info">
            <table>
                <tr>
                    <td>
                        <div class="label-xs">Employee ID</div>
                        <div class="value-mono">{{ $detail->employee->employee_id }}</div>
                    </td>
                    <td>
                        <div class="label-xs">Employee Name</div>
                        <div class="value-sm">{{ $detail->employee->name }}</div>
                    </td>
                    <td>
                        <div class="label-xs">Department</div>
                        <div class="value-sm">{{ $detail->employee->department->name ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="label-xs">Designation</div>
                        <div class="value-sm">{{ $detail->employee->designation->name ?? '—' }}</div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="label-xs">Join Date</div>
                        <div class="value-sm">{{ $formatDate($detail->employee->join_date) }}</div>
                    </td>
                    <td>
                        <div class="label-xs">Employment Type</div>
                        <div class="value-sm" style="text-transform: capitalize;">
                            {{ str_replace('_', ' ', $detail->employee->employment_type) }}
                        </div>
                    </td>
                    <td>
                        <div class="label-xs">Pay Period</div>
                        <div class="value-sm">{{ $monthLabel }}</div>
                    </td>
                    <td>
                        <div class="label-xs">Payment Status</div>
                        <span class="badge {{ $detail->payment_status === 'paid' ? 'badge-paid' : 'badge-unpaid' }}">
                            {{ $detail->payment_status }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Attendance Summary -->
        <div class="attendance">
            <div class="attendance-title">Attendance Summary</div>
            <table>
                <tr>
                    <td>
                        <div class="att-value">{{ $detail->total_working_days }}</div>
                        <div class="att-label">Working Days</div>
                    </td>
                    <td>
                        <div class="att-value text-green">{{ $detail->present_days }}</div>
                        <div class="att-label">Present</div>
                    </td>
                    <td>
                        <div class="att-value {{ $detail->absent_days > 0 ? 'text-red' : 'text-gray' }}">
                            {{ $detail->absent_days }}
                        </div>
                        <div class="att-label">Absent</div>
                    </td>
                    <td>
                        <div class="att-value text-blue">{{ $detail->leave_days }}</div>
                        <div class="att-label">Leave</div>
                    </td>
                    <td>
                        <div class="att-value text-purple">{{ $detail->ot_hours }}</div>
                        <div class="att-label">OT Hours</div>
                    </td>
                    <td>
                        <div class="att-value {{ $detail->late_minutes > 0 ? 'text-orange' : 'text-gray' }}">
                            {{ $detail->late_minutes }}
                        </div>
                        <div class="att-label">Late (min)</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Earnings & Deductions -->
        <div class="earn-ded">
            <table>
                <tr>
                    <!-- Earnings -->
                    <td>
                        <div class="section-title">Earnings</div>
                        <table class="line-table">
                            @foreach ($earnings as $item)
                                @if ($item['value'] > 0)
                                    <tr>
                                        <td class="line-label">{{ $item['label'] }}</td>
                                        <td class="line-value"> {{ $formatAmount($item['value']) }}</td>
                                    </tr>
                                @endif
                            @endforeach
                            <tr class="total-row total-earn">
                                <td>Total Earnings</td>
                                <td class="line-value">BDT {{ $formatAmount($detail->gross_salary) }}</td>
                            </tr>
                        </table>
                    </td>

                    <!-- Deductions -->
                    <td>
                        <div class="section-title">Deductions</div>
                        <table class="line-table">
                            @foreach ($deductions as $item)
                                @if ($item['value'] > 0)
                                    <tr>
                                        <td class="line-label">{{ $item['label'] }}</td>
                                        <td class="line-value {{ $item['value'] > 0 ? 'ded-value-pos' : 'ded-value-zero' }}">
                                             {{ $formatAmount($item['value']) }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            <tr class="total-row total-ded">
                                <td>Total Deductions</td>
                                <td class="line-value">BDT {{ $formatAmount($detail->total_deduction) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Net Salary -->
        <div class="net-salary">
            <table>
                <tr>
                    <td style="width: 60%;">
                        <div class="net-salary-label">Net Salary Payable</div>
                        <div class="net-salary-sub">
                            Gross BDT{{ $formatAmount($detail->gross_salary) }}
                            - Deduction BDT{{ $formatAmount($detail->total_deduction) }}
                        </div>
                    </td>
                    <td style="width: 40%;">
                        <div class="net-salary-amount">BDT {{ $formatAmount($detail->net_salary) }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Payment Info -->
        @if ($detail->payment_status === 'paid')
            <div class="payment-info">
                <div class="payment-info-title">Payment Information</div>
                <table>
                    <tr>
                        <td>
                            <div class="label-xs">Payment Date</div>
                            <div class="value-sm">{{ $formatDate($detail->payment_date) }}</div>
                        </td>
                        <td>
                            <div class="label-xs">Payment Method</div>
                            <div class="value-sm" style="text-transform: uppercase;">{{ $detail->payment_method }}</div>
                        </td>
                        @if ($detail->transaction_reference)
                            <td>
                                <div class="label-xs">Transaction Ref</div>
                                <div class="value-mono">{{ $detail->transaction_reference }}</div>
                            </td>
                        @endif
                        @if ($detail->payment_notes)
                            <td>
                                <div class="label-xs">Notes</div>
                                <div class="value-sm">{{ $detail->payment_notes }}</div>
                            </td>
                        @endif
                    </tr>
                </table>
            </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <table>
                <tr>
                    <td style="width: 60%; vertical-align: bottom;">
                        <div class="footer-note">Generated: {{ now()->format('d M, Y') }}</div>
                        <div class="footer-note" style="margin-top: 2px;">This is a system generated payslip.</div>
                    </td>
                    <td style="width: 40%; vertical-align: bottom;">
                        <div class="signature-box">
                            <div class="signature-label">Authorized Signature</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

    </div>

</body>
</html>
