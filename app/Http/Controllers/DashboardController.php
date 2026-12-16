<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\DomainHostingManagement;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\PurchaseVoucher;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Show the dashboard with live business summary.
     */
    public function index()
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $previousMonthStart = $now->copy()->subMonth()->startOfMonth();
        $previousMonthEnd = $now->copy()->subMonth()->endOfMonth();

        // BDT equivalent expression for invoice amounts.
        $invoiceBdt = "CASE
            WHEN invoices.currency = 'BDT' OR invoices.currency IS NULL THEN invoices.total_amount
            WHEN invoices.exchange_rate IS NOT NULL AND invoices.exchange_rate > 0 THEN invoices.total_amount * invoices.exchange_rate
            ELSE invoices.total_amount
        END";

        $totalInvoiced = (float) DB::table('invoices')->sum(DB::raw($invoiceBdt));
        $totalReceived = (float) DB::table('payments as p')
            ->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->sum(DB::raw("CASE
                WHEN i.id IS NULL OR i.currency = 'BDT' OR i.currency IS NULL THEN p.amount
                WHEN i.exchange_rate IS NOT NULL AND i.exchange_rate > 0 THEN p.amount * i.exchange_rate
                ELSE p.amount
            END"));
        $totalOutstanding = max($totalInvoiced - $totalReceived, 0);

        $invoicedThisMonth = (float) DB::table('invoices')
            ->whereBetween('invoice_date', [$monthStart->toDateString(), $now->toDateString()])
            ->sum(DB::raw($invoiceBdt));
        $invoicedLastMonth = (float) DB::table('invoices')
            ->whereBetween('invoice_date', [$previousMonthStart->toDateString(), $previousMonthEnd->toDateString()])
            ->sum(DB::raw($invoiceBdt));
        $invoicedGrowth = $invoicedLastMonth > 0
            ? round((($invoicedThisMonth - $invoicedLastMonth) / $invoicedLastMonth) * 100, 1)
            : ($invoicedThisMonth > 0 ? 100.0 : 0.0);

        $receivedThisMonth = (float) DB::table('payments as p')
            ->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->whereBetween('p.payment_date', [$monthStart->toDateString(), $now->toDateString()])
            ->sum(DB::raw("CASE
                WHEN i.id IS NULL OR i.currency = 'BDT' OR i.currency IS NULL THEN p.amount
                WHEN i.exchange_rate IS NOT NULL AND i.exchange_rate > 0 THEN p.amount * i.exchange_rate
                ELSE p.amount
            END"));

        // Purchases
        $purchaseBdt = "COALESCE(NULLIF(purchase_vouchers.total_amount_bdt, 0),
            CASE WHEN purchase_vouchers.exchange_rate IS NOT NULL AND purchase_vouchers.exchange_rate > 0
                THEN purchase_vouchers.total_amount * purchase_vouchers.exchange_rate
                ELSE purchase_vouchers.total_amount END)";
        $totalPurchases = (float) DB::table('purchase_vouchers')->sum(DB::raw($purchaseBdt));
        $pendingPurchases = (float) DB::table('purchase_vouchers')
            ->where('status', '!=', 'paid')
            ->sum(DB::raw($purchaseBdt));

        // Invoice status breakdown
        $statusRows = DB::table('invoices')
            ->selectRaw("status, COUNT(*) as count, SUM($invoiceBdt) as total")
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status,
                'count' => (int) $row->count,
                'total' => (float) $row->total,
            ])
            ->values();

        // Monthly trend (last 6 months, BDT equivalent). If the current month has
        // no activity, end the window at the latest invoice/payment month so the
        // chart shows the most recent real data instead of empty bars.
        $latestActivity = collect([
            DB::table('invoices')->max('invoice_date'),
            DB::table('payments')->max('payment_date'),
        ])->filter()->map(fn ($date) => Carbon::parse($date))->max();
        $anchor = ($latestActivity && $latestActivity->lt($now->copy()->startOfMonth()))
            ? $latestActivity->copy()
            : $now->copy();

        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $months->push($anchor->copy()->subMonthsNoOverflow($i)->startOfMonth());
        }
        $spansYears = $months->first()->year !== $months->last()->year;
        $monthStartDate = $months->first()->toDateString();
        $monthEndDate = $months->last()->copy()->endOfMonth()->toDateString();

        $invoicedByMonth = DB::table('invoices')
            ->whereBetween('invoice_date', [$monthStartDate, $monthEndDate])
            ->selectRaw("DATE_FORMAT(invoice_date, '%Y-%m') as ym, SUM($invoiceBdt) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $receivedByMonth = DB::table('payments as p')
            ->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->whereBetween('p.payment_date', [$monthStartDate, $monthEndDate])
            ->selectRaw("DATE_FORMAT(p.payment_date, '%Y-%m') as ym, SUM(CASE
                WHEN i.id IS NULL OR i.currency = 'BDT' OR i.currency IS NULL THEN p.amount
                WHEN i.exchange_rate IS NOT NULL AND i.exchange_rate > 0 THEN p.amount * i.exchange_rate
                ELSE p.amount
            END) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthly = $months->map(fn (Carbon $month) => [
            'label' => $spansYears ? $month->format('M y') : $month->format('M'),
            'key' => $month->format('Y-m'),
            'invoiced' => (float) ($invoicedByMonth[$month->format('Y-m')] ?? 0),
            'received' => (float) ($receivedByMonth[$month->format('Y-m')] ?? 0),
        ])->values();

        // Recent invoices
        $recentInvoices = Invoice::with('client')
            ->withSum('payments', 'amount')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'client_name' => $invoice->client->name ?? '—',
                'invoice_date' => $invoice->invoice_date ? Carbon::parse($invoice->invoice_date)->toDateString() : null,
                'total_amount' => (float) $invoice->total_amount,
                'paid_amount' => (float) ($invoice->payments_sum_amount ?? 0),
                'currency' => $invoice->currency ?? 'BDT',
                'status' => $invoice->status,
            ]);

        // Recent payments
        $recentPayments = Payment::with(['client', 'invoice'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'invoice_no' => $payment->invoice->invoice_no ?? '—',
                'client_name' => $payment->client->name ?? '—',
                'amount' => (float) $payment->amount,
                'currency' => $payment->invoice->currency ?? 'BDT',
                'payment_date' => $payment->payment_date ? Carbon::parse($payment->payment_date)->toDateString() : null,
                'payment_method' => $payment->payment_method,
            ]);

        // Top outstanding clients
        $invoicedPerClient = DB::table('invoices')
            ->selectRaw("client_id, SUM($invoiceBdt) as total")
            ->groupBy('client_id')
            ->pluck('total', 'client_id');

        $paidPerClient = DB::table('payments as p')
            ->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->selectRaw("p.client_id, SUM(CASE
                WHEN i.id IS NULL OR i.currency = 'BDT' OR i.currency IS NULL THEN p.amount
                WHEN i.exchange_rate IS NOT NULL AND i.exchange_rate > 0 THEN p.amount * i.exchange_rate
                ELSE p.amount
            END) as total")
            ->groupBy('p.client_id')
            ->pluck('total', 'p.client_id');

        $clients = Client::orderBy('name')->get(['id', 'name']);
        $topOutstanding = $clients
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'due' => max((float) ($invoicedPerClient[$client->id] ?? 0) - (float) ($paidPerClient[$client->id] ?? 0), 0),
            ])
            ->filter(fn ($row) => $row['due'] > 0)
            ->sortByDesc('due')
            ->take(5)
            ->values();

        // Domain / hosting expiries (next 60 days or already expired)
        $expiryLimit = $now->copy()->addDays(60);
        $expiringServices = DomainHostingManagement::all()
            ->map(function (DomainHostingManagement $record) use ($now) {
                $entries = collect($record->expiryEntries())
                    ->filter(fn ($entry) => $entry['date'] !== null)
                    ->sortBy(fn ($entry) => $entry['date']->timestamp);

                $nearest = $entries->first();
                if (! $nearest) {
                    return null;
                }

                return [
                    'id' => $record->id,
                    'website_url' => $record->website_url,
                    'client_name' => $record->client_name ?: $record->website_url,
                    'label' => $nearest['label'],
                    'service_type' => $record->service_type,
                    'status' => $record->status,
                    'expire_date' => $nearest['date']->toDateString(),
                    'days_left' => (int) $now->copy()->startOfDay()->diffInDays($nearest['date']->copy()->startOfDay(), false),
                ];
            })
            ->filter(fn ($row) => $row !== null && Carbon::parse($row['expire_date'])->lte($expiryLimit))
            ->sortBy('expire_date')
            ->take(5)
            ->values();

        // Overdue invoices: past due date, not draft/paid/cancelled, balance still open.
        $overdue = Invoice::withSum('payments', 'amount')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $now->toDateString())
            ->whereNotIn('status', ['paid', 'draft', 'cancelled'])
            ->get()
            ->map(function (Invoice $invoice) {
                $remaining = (float) $invoice->total_amount - (float) ($invoice->payments_sum_amount ?? 0);
                if ($remaining <= 0) {
                    return null;
                }
                $isBdt = $invoice->currency === null || $invoice->currency === 'BDT';
                $rate = (float) $invoice->exchange_rate > 0 ? (float) $invoice->exchange_rate : 1;

                return $isBdt ? $remaining : $remaining * $rate;
            })
            ->filter(fn ($amount) => $amount !== null)
            ->values();
        $overdueCount = $overdue->count();
        $overdueAmount = (float) $overdue->sum();

        // Business counts
        $totalClients = Client::count();
        $activeClients = Client::where('status', 1)->count();
        $totalVendors = Vendor::count();
        $activeEmployees = Employee::where('status', 'active')->count();
        $activeLoans = Loan::where('status', 1)->count();
        $totalLoanAmount = (float) Loan::where('status', 1)->sum('loan_amount');

        return Inertia::render('Dashboard', [
            'stats' => [
                'total_invoiced' => $totalInvoiced,
                'total_received' => $totalReceived,
                'total_outstanding' => $totalOutstanding,
                'total_purchases' => $totalPurchases,
                'pending_purchases' => $pendingPurchases,
                'invoiced_this_month' => $invoicedThisMonth,
                'received_this_month' => $receivedThisMonth,
                'invoiced_growth' => $invoicedGrowth,
                'total_clients' => $totalClients,
                'active_clients' => $activeClients,
                'total_vendors' => $totalVendors,
                'active_employees' => $activeEmployees,
                'active_loans' => $activeLoans,
                'total_loan_amount' => $totalLoanAmount,
                'total_invoices' => Invoice::count(),
                'overdue_invoices' => $overdueCount,
                'overdue_amount' => $overdueAmount,
            ],
            'invoiceStatus' => $statusRows,
            'monthly' => $monthly,
            'recentInvoices' => $recentInvoices,
            'recentPayments' => $recentPayments,
            'topOutstanding' => $topOutstanding,
            'expiringServices' => $expiringServices,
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
