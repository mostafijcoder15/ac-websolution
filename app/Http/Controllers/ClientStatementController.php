<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use Barryvdh\DomPDF\Facade\Pdf;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use DB;

class ClientStatementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $query = Client::with([
            'invoices.payments'
        ])->whereHas('invoices');

        // Client Filter
        if ($request->filled('client_id')) {
            $query->where('id', $request->client_id);
        }

        // Search Client
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $summaryClients = (clone $query)->get();

        $totalInvoiceAmount = $summaryClients->sum(function ($client) {
            return $client->invoices->sum('total_amount');
        });

        $totalPaidAmount = $summaryClients->sum(function ($client) {
            return $client->invoices->sum(function ($invoice) {
                return $invoice->payments->sum('amount');
            });
        });

        $totalDueAmount = $totalInvoiceAmount - $totalPaidAmount;

        $clients = $query
            ->orderBy('name')
            ->paginate(40)
            ->withQueryString();

        $clients->getCollection()->transform(function ($client) {

            $totalInvoice = $client->invoices->sum('total_amount');

            $totalPaid = $client->invoices->sum(function ($invoice) {
                return $invoice->payments->sum('amount');
            });

            $totalDue = $totalInvoice - $totalPaid;

            return [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'client_type' => $client->client_type,
                'total_invoice' => $totalInvoice,
                'total_paid' => $totalPaid,
                'total_due' => $totalDue,
            ];
        });

         $clientList = Client::orderBy('name')
            ->select('id', 'name')
            ->whereHas('invoices')
            ->get();

        return Inertia::render('client_statement/ClientOutstanding',[
            'clients' => $clients,
            'clientList' => $clientList,
            'filters' => $request->only(['search', 'client_id']),
            'summary' => [
                'total_invoice_amount' => $totalInvoiceAmount,
                'total_paid_amount'    => $totalPaidAmount,
                'total_due_amount'     => $totalDueAmount,
            ]
        ]);
    }

    /**
     * Download Client Outstanding report as PDF
     */
    public function downloadPdf(Request $request)
    {
        $query = Client::with(['invoices.payments'])->whereHas('invoices');

        if ($request->filled('client_id')) {
            $query->where('id', $request->client_id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $clients = $query->orderBy('name')->get();

        // Transform data same as index()
        $rows = $clients->map(function ($client) {
            $totalInvoice = $client->invoices->sum('total_amount');
            $totalPaid = $client->invoices->sum(fn($inv) => $inv->payments->sum('amount'));
            return [
                'id'           => $client->id,
                'name'         => $client->name,
                'email'        => $client->email,
                'phone'        => $client->phone,
                'client_type'  => $client->client_type,
                'total_invoice'=> $totalInvoice,
                'total_paid'   => $totalPaid,
                'total_due'    => $totalInvoice - $totalPaid,
            ];
        });

        $summary = [
            'total_invoice_amount' => $rows->sum('total_invoice'),
            'total_paid_amount'    => $rows->sum('total_paid'),
            'total_due_amount'     => $rows->sum('total_due'),
        ];

        $clientName = $clients->count() === 1 ? $clients->first()->name : null;

        $pdf = Pdf::loadView('pdf.client-outstanding', [
            'rows' => $rows,
            'summary' => $summary,
            'filters' => $request->only(['search', 'client_id']),
            'clientName' => $clientName,
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        $filename = 'client-outstanding-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Download a client's invoices (Invoice tab data) as PDF
     */
    public function downloadInvoicesPdf(string $id)
    {
        $client = Client::findOrFail($id);

        $invoices = $client->invoices()
            ->withSum('payments', 'amount')
            ->latest()
            ->get();

        $rows = $invoices->map(fn ($inv) => [
            'invoice_no'   => $inv->invoice_no,
            'invoice_date' => $inv->invoice_date,
            'currency'     => $inv->currency ?? 'BDT',
            'total_amount' => (float) $inv->total_amount,
            'paid_amount'  => (float) $inv->payments_sum_amount,
            'balance'      => (float) $inv->total_amount - (float) $inv->payments_sum_amount,
            'status'       => $inv->status,
        ]);

        $totals = [
            'total' => $rows->sum('total_amount'),
            'paid'  => $rows->sum('paid_amount'),
            'due'   => $rows->sum('balance'),
        ];

        $pdf = Pdf::loadView('pdf.client-invoices', [
            'client'      => $client,
            'rows'        => $rows,
            'totals'      => $totals,
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait');

        $filename = 'client-invoices-' . Str::slug($client->name) . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $activeTab = $request->get('tab', 'invoice');

        $client = Client::withCount([
            'invoices',
            'payments'
        ])->findOrFail($id);

        $invoices = $client->invoices()
            ->withSum('payments', 'amount')
            ->latest()
            ->paginate(10, ['*'], 'invoice_page')
            ->withQueryString();


        $invoices->getCollection()->transform(function ($invoice) {
            $invoice->paid_amount = $invoice->payments_sum_amount;
            $invoice->balance = $invoice->total_amount - $invoice->payments_sum_amount;

            return $invoice;
        });

        $payments = $client->payments()
            ->with('invoice')
            ->latest()
            ->paginate(10, ['*'], 'payment_page')
            ->withQueryString();

        $totalInvoiceAmount = $client->invoices()->sum('total_amount');

        $totalPaidAmount = $client->payments()->sum('amount');

        $totalDueAmount = $totalInvoiceAmount - $totalPaidAmount;


        return Inertia::render('client_statement/ClientStatement', [
            'client' => $client,
            'invoices' => $invoices,
            'payments' => $payments,
            'activeTab' => $activeTab,
            'totalInvoiceAmount' => $totalInvoiceAmount,
            'totalPaidAmount' => $totalPaidAmount,
            'totalDueAmount' => $totalDueAmount,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function updateClient(Request $request, string $id)
    {
        $client = Client::find($id);

        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'attention'             => 'nullable|string|max:255',
            'email'                 => 'nullable|email|unique:clients,email,' . $id,
            'phone'                 => 'nullable|string|max:20',
            'client_type'           => 'required|in:Local,International',
            'address'               => 'required|string',
        ]);

        // Update user
        $client->update($validated);

        return redirect()->back()
            ->with('success', 'Client updated successfully!');
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateNote(Request $request, Client $client)
    {
        $request->validate([
            'note' => 'nullable|string'
        ]);

        $client->update([
            'note' => $request->note
        ]);

        return back();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
