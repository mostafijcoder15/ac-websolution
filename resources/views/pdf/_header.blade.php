{{-- Shared company header for all PDFs — Payslip style --}}
<div style="background-color:#1e3a8a; color:#ffffff; padding:22px 30px; border-radius:10px; margin-bottom:14px;">
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="width:60%; vertical-align:top;">
                <div style="font-size:20px; font-weight:bold; letter-spacing:0.5px;">{{ $title ?? 'Report' }}</div>
                <div style="color:#bfdbfe; font-size:11px; margin-top:4px;">{{ $subtitle ?? '' }}</div>
                <div style="color:#93c5fd; font-size:9px; margin-top:6px;">Generated: {{ $generatedAt ?? now()->format('d M Y, h:i A') }}</div>
            </td>
            <td style="width:40%; vertical-align:top; text-align:right;">
                <div style="font-size:16px; font-weight:bold;">WebSolution IT Limited</div>
                <div style="color:#bfdbfe; font-size:11px; margin-top:2px;">Siddeswari, Dhaka-1217</div>
                <div style="color:#bfdbfe; font-size:9px; margin-top:2px;">websolutioninfo24@gmail.com</div>
            </td>
        </tr>
    </table>
</div>
