<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ServiceReportController extends Controller
{
    public function index(Request $request)
    {
        $groups = $this->buildGroupedReport($request);

        return Inertia::render('reports/ServiceReport', [
            'groups'     => $groups,
            'grandTotal' => collect($groups)->sum('category_total'),
            'categories' => ServiceCategory::orderBy('name')->get(['id', 'name']),
            'services'   => Service::orderBy('name')->get(['id', 'name', 'service_type', 'category_id']),
            'filters'    => $request->only(['category_id', 'service_id', 'from_date', 'to_date', 'status']),
        ]);
    }

    public function downloadPdf(Request $request)
    {
        $groups = $this->buildGroupedReport($request);
        $grandTotal = collect($groups)->sum('category_total');

        $pdf = Pdf::loadView('pdf.service-report', [
            'groups'      => $groups,
            'grandTotal'  => $grandTotal,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle'    => $this->buildFilterSubtitle($request->only([
                'category_id', 'service_id', 'from_date', 'to_date', 'status',
            ])),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('service-report-' . now()->format('Ymd-His') . '.pdf');
    }

    private function buildGroupedReport(Request $request): array
    {
        $rows = InvoiceItem::query()
            ->join('services', 'services.id', '=', 'invoice_items.service_id')
            ->leftJoin('service_categories', 'service_categories.id', '=', 'services.category_id')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->when($request->filled('category_id'), fn ($q) =>
                $q->where('services.category_id', $request->category_id)
            )
            ->when($request->filled('service_id'), fn ($q) =>
                $q->where('invoice_items.service_id', $request->service_id)
            )
            ->when($request->filled('status'), fn ($q) =>
                $q->where('invoices.status', $request->status)
            )
            ->when(!$request->filled('status'), fn ($q) =>
                $q->where('invoices.status', '!=', 'cancelled')
            )
            ->when($request->filled('from_date') || $request->filled('to_date'), function ($q) use ($request) {
                $from = $request->filled('from_date') ? $this->parseDate($request->from_date) : null;
                $to   = $request->filled('to_date') ? $this->parseDate($request->to_date) : null;

                if ($from && $to) {
                    $q->whereBetween('invoices.invoice_date', [$from, $to]);
                } elseif ($from) {
                    $q->whereDate('invoices.invoice_date', '>=', $from);
                } elseif ($to) {
                    $q->whereDate('invoices.invoice_date', '<=', $to);
                }
            })
            ->select(
                'service_categories.id as category_id',
                DB::raw("COALESCE(service_categories.name, 'Uncategorized') as category_name"),
                'services.id as service_id',
                'services.name as service_name',
                'services.service_type',
                DB::raw('SUM(COALESCE(invoice_items.total_price, invoice_items.quantity * invoice_items.unit_price)) as total_amount'),
                DB::raw('SUM(invoice_items.quantity) as total_qty')
            )
            ->groupBy(
                'service_categories.id',
                'service_categories.name',
                'services.id',
                'services.name',
                'services.service_type'
            )
            ->orderBy('category_name')
            ->orderBy('services.name')
            ->get();

        return $rows
            ->groupBy('category_name')
            ->map(function ($items, $categoryName) {
                $mapped = $items->map(fn ($row) => [
                    'service_id'   => $row->service_id,
                    'item'         => $row->service_name,
                    'service_type' => $row->service_type,
                    'total_qty'    => (float) $row->total_qty,
                    'total_amount' => (float) $row->total_amount,
                ])->values();

                return [
                    'category_id'    => $items->first()->category_id,
                    'category'       => $categoryName,
                    'items'          => $mapped,
                    'category_total' => $mapped->sum('total_amount'),
                ];
            })
            ->values()
            ->all();
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];

        if (!empty($filters['from_date'])) {
            $parts[] = 'From: ' . $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $parts[] = 'To: ' . $filters['to_date'];
        }
        if (!empty($filters['status'])) {
            $parts[] = 'Status: ' . ucfirst($filters['status']);
        }
        if (!empty($filters['category_id'])) {
            $cat = ServiceCategory::find($filters['category_id']);
            if ($cat) {
                $parts[] = 'Category: ' . $cat->name;
            }
        }
        if (!empty($filters['service_id'])) {
            $svc = Service::find($filters['service_id']);
            if ($svc) {
                $parts[] = 'Service: ' . $svc->name;
            }
        }

        return $parts ? implode(' | ', $parts) : 'All services (excluding cancelled)';
    }

    private function parseDate(?string $dateString): ?string
    {
        if (!$dateString) {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'm/d/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $dateString)->format('Y-m-d');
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
