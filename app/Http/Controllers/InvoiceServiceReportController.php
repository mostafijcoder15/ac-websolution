<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Service;
use App\Models\ServiceCategory;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InvoiceServiceReportController extends Controller
{
    public function index(Request $request)
    {
        $invoices = $this->buildQuery($request)
            ->paginate(20)
            ->through(fn ($invoice) => $this->mapInvoiceGroup($invoice, $request))
            ->withQueryString();

        return Inertia::render('Invoices/ServiceItemsReport', [
            'invoices'   => $invoices,
            'categories' => ServiceCategory::orderBy('name')->get(['id', 'name']),
            'services'   => Service::orderBy('name')->get(['id', 'name', 'category_id', 'item_type', 'service_type']),
            'filters'    => $request->only(['category_id', 'service_id', 'from_date', 'to_date', 'status', 'search']),
        ]);
    }

    public function downloadPdf(Request $request)
    {
        $groups = $this->buildQuery($request)
            ->get()
            ->map(fn ($invoice) => $this->mapInvoiceGroup($invoice, $request))
            ->filter(fn ($group) => count($group['items']) > 0)
            ->values();

        $grandTotal = $groups->sum('grand_total');

        $pdf = Pdf::loadView('pdf.invoice-service-items', [
            'groups'      => $groups,
            'filters'     => $request->only(['category_id', 'service_id', 'from_date', 'to_date', 'status', 'search']),
            'generatedAt' => now()->format('d M Y, h:i A'),
            'grandTotal'  => $grandTotal,
            'subtitle'    => $this->buildFilterSubtitle($request->only([
                'category_id', 'service_id', 'from_date', 'to_date', 'status', 'search',
            ])),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('invoice-wise-service-items-' . now()->format('Ymd-His') . '.pdf');
    }

    private function buildQuery(Request $request)
    {
        return Invoice::query()
            ->with([
                'client:id,name',
                'itemDetails.service:id,name,category_id,item_type',
                'itemDetails.service.category:id,name',
            ])
            ->whereHas('itemDetails', function ($q) use ($request) {
                $q->when($request->filled('service_id'), fn ($qq) =>
                    $qq->where('service_id', $request->service_id)
                )->when($request->filled('category_id'), fn ($qq) =>
                    $qq->whereHas('service', fn ($s) =>
                        $s->where('category_id', $request->category_id)
                    )
                );
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($qq) use ($s) {
                    $qq->where('invoice_no', 'like', "%{$s}%")
                        ->orWhereHas('client', fn ($c) =>
                            $c->where('name', 'like', "%{$s}%")
                        );
                });
            })
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->status)
            )
            ->when($request->filled('from_date') || $request->filled('to_date'), function ($q) use ($request) {
                $from = $request->filled('from_date') ? $this->parseDate($request->from_date) : null;
                $to   = $request->filled('to_date') ? $this->parseDate($request->to_date) : null;

                if ($from && $to) {
                    $q->whereBetween('invoice_date', [$from, $to]);
                } elseif ($from) {
                    $q->whereDate('invoice_date', '>=', $from);
                } elseif ($to) {
                    $q->whereDate('invoice_date', '<=', $to);
                }
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id');
    }

    private function mapInvoiceGroup(Invoice $invoice, Request $request): array
    {
        $items = $invoice->itemDetails
            ->filter(function ($item) use ($request) {
                if ($request->filled('service_id') && (int) $item->service_id !== (int) $request->service_id) {
                    return false;
                }
                if ($request->filled('category_id')) {
                    $categoryId = $item->service?->category_id;
                    if ((int) $categoryId !== (int) $request->category_id) {
                        return false;
                    }
                }
                return true;
            })
            ->map(fn ($item) => [
                'id'           => $item->id,
                'category'     => $item->service?->category?->name ?? '—',
                'item'         => $item->service?->name ?? ($item->description ?: '—'),
                'quantity'     => (float) $item->quantity,
                'unit_price'   => (float) $item->unit_price,
                'remarks'      => $item->remarks ?? '',
                'total_amount' => (float) ($item->total_price ?? ($item->quantity * $item->unit_price)),
            ])
            ->values();

        return [
            'id'           => $invoice->id,
            'invoice_no'   => $invoice->invoice_no,
            'client_name'  => $invoice->client?->name ?? '—',
            'invoice_date' => $invoice->invoice_date,
            'status'       => $invoice->status,
            'currency'     => $invoice->currency ?? 'BDT',
            'description'  => $invoice->notes,
            'items'        => $items,
            'items_total'  => $items->sum('total_amount'),
            'sub_total'    => (float) ($invoice->sub_total ?? 0),
            'discount'     => (float) ($invoice->discount ?? 0),
            'vat'          => (float) ($invoice->vat ?? 0),
            'grand_total'  => (float) ($invoice->total_amount ?? 0),
        ];
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];

        if (!empty($filters['search'])) {
            $parts[] = 'Search: ' . $filters['search'];
        }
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

        return $parts ? implode(' | ', $parts) : 'All invoices';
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
                // try next format
            }
        }

        try {
            return Carbon::parse($dateString)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
