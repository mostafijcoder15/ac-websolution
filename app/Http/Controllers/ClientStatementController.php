<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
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

        // Search Client
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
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
            ->paginate(20)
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

        return Inertia::render('client_statement/ClientOutstanding',[
            'clients' => $clients,
            'filters' => $request->only(['search']),
            'summary' => [
                'total_invoice_amount' => $totalInvoiceAmount,
                'total_paid_amount'    => $totalPaidAmount,
                'total_due_amount'     => $totalDueAmount,
            ]
        ]);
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
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
