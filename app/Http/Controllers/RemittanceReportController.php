<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RemittanceReportController extends Controller
{
    public function index(Request $request)
    {
        $payments = $this->buildQuery($request)->paginate(40)->withQueryString();

        // Totals are computed over the FULL filtered set (not just the page)
        $totalsQuery = $this->buildQuery($request);
        $grandTotal = (clone $totalsQuery)->sum('payments.amount');
        $bankTotal = (clone $totalsQuery)->whereNotNull('payments.bank_id')->sum('payments.amount');
        $mobileTotal = (clone $totalsQuery)->whereNotNull('payments.mobile_bank_id')->sum('payments.amount');

        return Inertia::render('reports/RemittanceReport', [
            'payments' => $payments,
            'grandTotal' => (float) $grandTotal,
            'bankTotal' => (float) $bankTotal,
            'mobileTotal' => (float) $mobileTotal,
            'filters' => $request->only(['search', 'channel', 'from_date', 'to_date']),
        ]);
    }

    public function downloadPdf(Request $request)
    {
        $rows = $this->buildQuery($request)->get();
        $grandTotal = $rows->sum('amount');
        $bankTotal = $rows->whereNotNull('bank_id')->sum('amount');
        $mobileTotal = $rows->whereNotNull('mobile_bank_id')->sum('amount');

        $pdf = Pdf::loadView('pdf.remittance-report', [
            'rows' => $rows,
            'grandTotal' => $grandTotal,
            'bankTotal' => $bankTotal,
            'mobileTotal' => $mobileTotal,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle' => $this->buildFilterSubtitle($request->only([
                'search', 'channel', 'from_date', 'to_date',
            ])),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('remittance-report-' . now()->format('Ymd-His') . '.pdf');
    }

    private function buildQuery(Request $request)
    {
        return Payment::query()
            ->with(['bank', 'branch', 'mobileBank', 'mobileAccount'])
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('clients', 'payments.client_id', '=', 'clients.id')
            ->select(
                'payments.*',
                'invoices.invoice_no',
                'clients.name as client_name'
            )
            ->where('payments.payment_method', 'Remittance')
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($qq) use ($request) {
                    $qq->where('invoices.invoice_no', 'like', "%{$request->search}%")
                        ->orWhere('clients.name', 'like', "%{$request->search}%")
                        ->orWhere('payments.account_no', 'like', "%{$request->search}%")
                        ->orWhere('payments.mobile_account_no', 'like', "%{$request->search}%");
                });
            })
            // Channel is inferred from which FK group is filled (no schema change):
            // Bank = bank_id present (covers all OLD remittance rows), Mobile Wallet = mobile_bank_id present
            ->when($request->channel === 'Bank', fn ($q) => $q->whereNotNull('payments.bank_id'))
            ->when($request->channel === 'Mobile Wallet', fn ($q) => $q->whereNotNull('payments.mobile_bank_id'))
            ->when($request->filled('from_date') || $request->filled('to_date'), function ($q) use ($request) {
                $from = $request->filled('from_date') ? $this->parseDate($request->from_date) : null;
                $to = $request->filled('to_date') ? $this->parseDate($request->to_date) : null;

                if ($from && $to) {
                    if ($from > $to) {
                        return;
                    }
                    $q->whereBetween('payments.payment_date', [$from, $to]);
                } elseif ($from) {
                    $q->whereDate('payments.payment_date', '>=', $from);
                } elseif ($to) {
                    $q->whereDate('payments.payment_date', '<=', $to);
                }
            })
            ->latest('payments.payment_date')
            ->latest('payments.id');
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];

        if (!empty($filters['channel'])) {
            $parts[] = 'Channel: ' . $filters['channel'];
        }
        if (!empty($filters['from_date'])) {
            $parts[] = 'From: ' . $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $parts[] = 'To: ' . $filters['to_date'];
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: ' . $filters['search'];
        }

        return $parts ? implode(' | ', $parts) : 'All remittance receipts';
    }

    private function parseDate(?string $dateString): ?string
    {
        if (!$dateString) {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, trim($dateString))->format('Y-m-d');
            } catch (\Throwable $e) {
                // try next
            }
        }

        try {
            return Carbon::parse($dateString)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
