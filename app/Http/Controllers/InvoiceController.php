<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ServiceCategory;
use App\Models\Service;
use App\Models\Client;
use App\Models\Vendor;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Invoice::query()
            ->with('client')
            ->withSum('payments as paid_amount', 'amount');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_no', 'like', '%' . $request->search . '%')
                ->orWhereHas('client', function ($q2) use ($request) {
                    $q2->where('name', 'like', '%' . $request->search . '%');
                });
            });
        }

        // Date filter
        if ($request->from_date && $request->to_date) {
            $query->whereBetween('invoice_date', [$request->from_date, $request->to_date]);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $invoices = $query->orderByDesc('invoice_date')
            ->paginate(40)
            ->through(function ($invoice) {

                $paidAmount = $invoice->payments->sum('amount');
                $dueAmount  = $invoice->total_amount - $paidAmount;

                return [
                    'id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'client_name' => $invoice->client->name ?? '',
                    'currency' => $invoice->currency ?? '',
                    'total_amount' => number_format($invoice->total_amount, 2),
                    'paid_amount' => number_format($paidAmount, 2),
                    'due_amount' => number_format($dueAmount, 2),
                    'status' => $invoice->status,
                    'invoice_date' => $invoice->invoice_date,
                    'is_approved' => (bool) $invoice->journal_entry_id
                        || in_array($invoice->status, ['approved', 'partial', 'paid', 'overdue', 'sent']),
                ];
            })
            ->withQueryString();

        return inertia('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => $request->only(['search', 'from_date', 'to_date', 'status']),
        ]);
    }

    /**
     * Download invoice list as PDF (filter-aware).
     */
    public function downloadListPdf(Request $request)
    {
        $query = Invoice::query()
            ->with('client')
            ->withSum('payments as paid_amount', 'amount');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_no', 'like', '%' . $request->search . '%')
                  ->orWhereHas('client', function ($q2) use ($request) {
                      $q2->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->from_date && $request->to_date) {
            $query->whereBetween('invoice_date', [$request->from_date, $request->to_date]);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $invoices = $query->orderByDesc('invoice_date')->get();

        $totalAmount  = $invoices->sum('total_amount');
        $totalPaid    = $invoices->sum('paid_amount');
        $totalDue     = $totalAmount - $totalPaid;

        $pdf = Pdf::loadView('pdf.invoice-list', [
            'invoices'    => $invoices,
            'filters'     => $request->only(['search', 'from_date', 'to_date', 'status']),
            'generatedAt' => now()->format('d M Y, h:i A'),
            'totalAmount' => $totalAmount,
            'totalPaid'   => $totalPaid,
            'totalDue'    => $totalDue,
            'subtitle'    => $this->buildFilterSubtitle($request->only(['search', 'from_date', 'to_date', 'status'])),
        ])->setPaper('a4', 'landscape');

        $filename = 'invoice-list-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];
        if (!empty($filters['search']))    $parts[] = 'Search: ' . $filters['search'];
        if (!empty($filters['from_date'])) $parts[] = 'From: ' . $filters['from_date'];
        if (!empty($filters['to_date']))   $parts[] = 'To: ' . $filters['to_date'];
        if (!empty($filters['status']))    $parts[] = 'Status: ' . ucfirst($filters['status']);
        return $parts ? implode(' | ', $parts) : 'All Records';
    }

    private function generateInvoiceNo()
    {
        $year = Carbon::now()->format('y');
        $prefix = 'INV-' . $year . '-';

        $lastInvoice = Invoice::where('invoice_no', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastSerial = (int) substr($lastInvoice->invoice_no, -3);
            $serial = $lastSerial + 1;
        } else {
            $serial = 1;
        }

        return $prefix . str_pad($serial, 3, '0', STR_PAD_LEFT);
    }

    private function generateJournalNo()
    {
        return JournalNoGenerator::generate('INV');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $serviceCat = ServiceCategory::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $services = Service::select(
            'id','name','service_type','billing_cycle','category_id'
        )->get();

        $clients  = Client::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        return Inertia::render('Invoices/CreateInvoice',[
            'invoice_no' => $this->generateInvoiceNo(),
            'serviceCat' => $serviceCat,
            'services'   => $services,
            'clients'    => $clients,
        ]);
    }



    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'currency' => 'required|in:BDT,USD',

            'invoice_no'   => 'required|string|max:50|unique:invoices,invoice_no',
            'item_type'    => 'required|required|max:30',
            'client_id'    => 'required|exists:clients,id',
            'invoice_date' => 'required|date_format:d-m-Y',
            'due_date'     => 'nullable|date_format:d-m-Y',
            'notes'        => 'nullable|string|max:255',
            'total_amount' => 'required|numeric|min:0',
            'sub_total'    => 'required|numeric|min:0',
            'discount'     => 'nullable|numeric|min:0',
            'vat'          => 'nullable|numeric|min:0',

            'items'              => 'required|array|min:1',
            'items.*.category_id'=> 'required|exists:service_categories,id',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.remarks'    => 'nullable|string',
        ]);

        $validated['invoice_date'] = Carbon::createFromFormat(
            'd-m-Y',
            $validated['invoice_date']
        )->format('Y-m-d');


        $validated['due_date'] = filled($validated['due_date'] ?? null)
            ? Carbon::createFromFormat('d-m-Y', $validated['due_date'])->format('Y-m-d')
            : null;


        DB::transaction(function () use ($validated) {

            // No journal entry here for any currency (BDT / USD).
            // Journal is created later from the Approve page for BDT invoices.

            $invoiceData = Invoice::create([
                'invoice_no'        => $validated['invoice_no'],
                'item_type'         => $validated['item_type'],
                'client_id'         => $validated['client_id'],
                'invoice_date'      => $validated['invoice_date'],
                'due_date'          => $validated['due_date'],
                'currency'          => $validated['currency'],
                'notes'             => $validated['notes'],
                'status'            => Invoice::STATUS_DRAFT,
                'total_amount'      => $validated['total_amount'],
                'sub_total'         => $validated['sub_total'] ?? 0,
                'discount'          => $validated['discount'] ?? 0,
                'vat'               => $validated['vat'] ?? 0,
            ]);

            foreach ($validated['items'] as $item) {
                InvoiceItem::create([
                    'invoice_id'  => $invoiceData->id,
                    'service_id'  => $item['service_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'remarks'     => $item['remarks'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);
            }

        });
        return redirect()
            ->route('invoice')
            ->with('success', 'Invoice created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $invoice = Invoice::with([
                'itemDetails.service',
                'client',
                'payments.bank',
                'payments.branch',
                'payments.mobileBank',
                'payments.mobileAccount',
            ])
        ->findOrFail($id);

        $paidAmount = $invoice->payments->sum('amount');

        $dueAmount = $invoice->total_amount - $paidAmount;

        $invoice->paid_amount = $paidAmount;
        $invoice->due_amount  = $dueAmount > 0 ? $dueAmount : 0;

        $invoice->item_details = $invoice->itemDetails;

        // Determine payment status
        if ($invoice->status === Invoice::STATUS_DRAFT) {
            // Draft (not approved yet) — do not derive a payment status.
        } elseif ($dueAmount <= 0) {
            $invoice->status = 'paid';
        } elseif ($paidAmount > 0 && $dueAmount > 0) {
            $invoice->status = 'partial';
        } elseif ($invoice->due_date && now()->gt($invoice->due_date) && $dueAmount > 0) {
            $invoice->status = 'overdue';
        } elseif ($invoice->status === 'approved') {
            $invoice->status = 'approved';
        } else {
            $invoice->status = 'unpaid';
        }

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       $invoices = Invoice::with([
              'itemDetails.service',
            ])->findOrFail($id);

        if ($invoices->invoice_date) {
            $invoices->invoice_date = Carbon::parse(
                $invoices->invoice_date
            )->format('d-m-Y');
        }

        if ($invoices->due_date) {
            $invoices->due_date = Carbon::parse(
                $invoices->due_date
            )->format('d-m-Y');
        }


        $serviceCat = ServiceCategory::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $services   = Service::select(
            'id','name','service_type','billing_cycle','category_id'
        )->get();

        $clients  = Client::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $invoices->itemDetails = $invoices->itemDetails->map(function ($row) {
            return [
                'id'          => $row->id,
                'category_id' => $row->service?->category_id,
                'service_id'  => $row->service_id,
                'quantity'    => (int) $row->quantity,
                'unit_price'  => (float) $row->unit_price,
                'remarks'     =>  $row->remarks,
            ];
        });


        return Inertia::render('Invoices/EditInvoice',[
            'invoices' => $invoices,
            'serviceCat' => $serviceCat,
            'services' => $services,
            'clients' => $clients,
        ]);
    }

    /**
     * Show the approve page: journal entry form (BDT) / direct approval (USD).
     */
    public function approvePage(string $id)
    {
        $invoice = Invoice::with([
            'itemDetails.service.category',
            'client',
            'payments',
        ])->findOrFail($id);

        if ($invoice->journal_entry_id || $invoice->status !== Invoice::STATUS_DRAFT) {
            return redirect()
                ->route('invoice')
                ->withErrors(['error' => 'This invoice is already approved.']);
        }

        $subtotal  = $invoice->itemDetails->sum('total_price');
        $vatAmount = ($subtotal * ($invoice->vat ?? 0)) / 100;
        $discount  = $invoice->discount ?? 0;
        $grandTotal = ($subtotal + $vatAmount) - $discount;

        $accounts = ChartOfAccount::where('is_active', 1)
            ->orderBy('account_code')
            ->get([
                'id',
                'account_code',
                'account_name',
                'account_type',
                'parent_id'
            ]);

        return Inertia::render('Invoices/Approve', [
            'invoice' => [
                'id'           => $invoice->id,
                'invoice_no'   => $invoice->invoice_no,
                'item_type'    => $invoice->item_type,
                'client_name'  => $invoice->client?->name ?? '—',
                'client_id'    => $invoice->client_id,
                'invoice_date' => Carbon::parse($invoice->invoice_date)->format('d-m-Y'),
                'due_date'     => $invoice->due_date ? Carbon::parse($invoice->due_date)->format('d-m-Y') : null,
                'currency'     => $invoice->currency,
                'notes'        => $invoice->notes,
                'status'       => $invoice->status,
                'sub_total'    => number_format($subtotal, 2, '.', ''),
                'vat'          => $invoice->vat ?? 0,
                'vat_amount'   => number_format($vatAmount, 2, '.', ''),
                'discount'     => number_format($discount, 2, '.', ''),
                'grand_total'  => number_format($grandTotal, 2, '.', ''),
                'item_details' => $invoice->itemDetails->map(fn ($row) => [
                    'service_name' => $row->service?->name ?? '—',
                    'quantity'     => (int) $row->quantity,
                    'unit_price'   => (float) $row->unit_price,
                    'total_price'  => (float) $row->total_price,
                ]),
            ],
            'accounts' => $accounts,
        ]);
    }

    /**
     * Approve the invoice: create BDT journal entry (manual COA rows),
     * set status approved, redirect back to invoice list.
     */
    public function approveStore(Request $request, string $id)
    {
        $invoice = Invoice::findOrFail($id);

        if ($invoice->journal_entry_id || $invoice->status !== Invoice::STATUS_DRAFT) {
            return back()->withErrors([
                'error' => 'This invoice is already approved.'
            ]);
        }

        $validated = $request->validate([
            'jaccounts' => [
                Rule::requiredIf($invoice->currency === 'BDT'),
                Rule::excludeIf($invoice->currency === 'USD'),
                'array',
                'min:2',
            ],

            'jaccounts.*.account_id' => [
                Rule::excludeIf($invoice->currency === 'USD'),
                'required',
                'exists:chart_of_accounts,id',
            ],

            'jaccounts.*.debit' => [
                Rule::excludeIf($invoice->currency === 'USD'),
                'nullable',
                'numeric',
                'min:0',
            ],

            'jaccounts.*.credit' => [
                Rule::excludeIf($invoice->currency === 'USD'),
                'nullable',
                'numeric',
                'min:0',
            ],

            'jaccounts.*.remarks' => [
                Rule::excludeIf($invoice->currency === 'USD'),
                'nullable',
                'string',
            ],
        ]);

        if ($invoice->currency === 'BDT') {

            $totalDebit = collect($validated['jaccounts'])->sum(function ($row) {
                return (float) ($row['debit'] ?? 0);
            });

            $totalCredit = collect($validated['jaccounts'])->sum(function ($row) {
                return (float) ($row['credit'] ?? 0);
            });

            if (round($totalDebit, 2) !== round($totalCredit, 2)) {
                return back()
                    ->withErrors([
                        'jaccounts' => 'Total Debit and Credit must be equal.'
                    ])
                    ->withInput();
            }
        }

        try {

            DB::transaction(function () use ($invoice, $validated) {

                /**
                 * BDT: post the sales journal (manual COA rows only — no auto fill).
                 * USD: no journal (existing behaviour).
                 */
                if ($invoice->currency === 'BDT') {

                    $journal = JournalEntry::create([
                        'voucher_no'       => $this->generateJournalNo(),
                        'transaction_date' => $invoice->invoice_date,
                        'transaction_type' => 'sale',
                        'description'      => $invoice->notes,
                    ]);

                    $invoice->update([
                        'journal_entry_id' => $journal->id,
                    ]);

                    foreach ($validated['jaccounts'] as $row) {

                        if (($row['debit'] ?? 0) == 0 && ($row['credit'] ?? 0) == 0) {
                            continue;
                        }

                        JournalEntryDetail::create([
                            'journal_entry_id' => $journal->id,
                            'account_id'       => $row['account_id'],
                            'debit'            => $row['debit'] ?? 0,
                            'credit'           => $row['credit'] ?? 0,
                            'remarks'          => $row['remarks'] ?? null,
                        ]);

                        $account = ChartOfAccount::find($row['account_id']);

                        $debit  = $row['debit'] ?? 0;
                        $credit = $row['credit'] ?? 0;

                        $balanceChange = 0;

                        switch ($account->account_type) {

                            case 'Asset':
                            case 'Expense':
                                $balanceChange = $debit - $credit;
                                break;

                            case 'Liability':
                            case 'Equity':
                            case 'Income':
                                $balanceChange = $credit - $debit;
                                break;
                        }

                        $account->increment('current_balance', $balanceChange);
                    }
                }

                $invoice->update([
                    'status' => 'approved',
                ]);
            });

            return redirect()
                ->route('invoice')
                ->with('success', 'Invoice approved successfully.');

        } catch (\Exception $e) {

            Log::error('Invoice Approve Failed', [
                'message' => $e->getMessage(),
                'line'    => $e->getLine(),
            ]);

            throw $e;
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {

        $updateData = Invoice::with('itemDetails')->findOrFail($id);

        /* ---------------- VALIDATION ---------------- */
        $validated = $request->validate([

            'currency' => 'required|in:BDT,USD',

            'invoice_no'   =>[
                'required','string','max:50',
                Rule::unique('invoices','invoice_no')->ignore($updateData->id),
            ],
            'item_type' => 'required|string|max:30',
            'client_id'    => 'required|exists:clients,id',
            'invoice_date' => 'required|date_format:d-m-Y',
            'due_date' => 'nullable|date_format:d-m-Y',
            'notes'      => 'nullable|string|max:255',
            'total_amount' => 'required|numeric|min:0',
            'sub_total'    => 'required|numeric|min:0',
            'discount'     => 'nullable|numeric|min:0',
            'vat'          => 'nullable|numeric|min:0',

            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.remarks'    => 'nullable|string',
        ]);

        $validated['invoice_date'] = Carbon::createFromFormat(
            'd-m-Y',
            $validated['invoice_date']
        )->format('Y-m-d');

        $validated['due_date'] = filled($validated['due_date'] ?? null)
            ? Carbon::createFromFormat('d-m-Y', $validated['due_date'])->format('Y-m-d')
            : null;

        try {

            /* -------- UPDATE VOUCHER -------- */
        DB::transaction(function () use ($updateData, $validated) {

            $updateData->update([
                'invoice_no'        => $validated['invoice_no'],
                'item_type'         => $validated['item_type'],
                'client_id'         => $validated['client_id'],
                'invoice_date'      => $validated['invoice_date'],
                'due_date'          => $validated['due_date'],
                'currency'          => $validated['currency'],
                'notes'             => $validated['notes'],
                'sub_total'         => $validated['sub_total'] ?? 0,
                'discount'          => $validated['discount'] ?? 0,
                'vat'               => $validated['vat'] ?? 0,
                'total_amount'      => $validated['total_amount'],
            ]);

            $existingIds = $updateData->itemDetails()->pluck('id')->toArray();
            $incomingIds = collect($validated['items'])->pluck('id')->filter()->toArray();

            $deleteIds = array_diff($existingIds, $incomingIds);

            if (!empty($deleteIds)) {
                InvoiceItem::whereIn('id', $deleteIds)->delete();
            }

            foreach ($validated['items'] as $item) {

                $data = [
                    'invoice_id'  => $updateData->id,
                    'service_id'  => $item['service_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'remarks'     => $item['remarks'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ];

                if (!empty($item['id'])) {
                    // UPDATE existing
                    InvoiceItem::where('id', $item['id'])
                        ->where('invoice_id', $updateData->id)
                        ->update($data);
                } else {
                    // INSERT new
                    InvoiceItem::create($data);
                }
            }

            /**
             * Journal entry is NOT touched here.
             * Draft invoices have no journal yet (BDT journal is created on approve),
             * and non-draft invoices are already blocked above.
             */

        });

        return redirect()
            ->route('invoice')
            ->with('success', 'Invoice updated successfully.');

        } catch (\Exception $e) {

            Log::error('Invoice Update Failed', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }


    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $invoice = Invoice::with('payments')->findOrFail($id);

        $totalPaid = $invoice->payments()->sum('amount');

        // Approved invoices must never be hard-deleted (they are posted to the ledger).
        if ($invoice->status === 'approved') {
            return back()->withErrors([
                'error' => 'Cannot delete invoice. This invoice is approved.'
            ]);
        }

        // Fully paid check
        if ($totalPaid >= $invoice->total_amount) {
            return back()->withErrors([
                'error' => 'Cannot delete invoice. Invoice is fully paid.'
            ]);
        }

        if ($invoice->payments()->exists()) {
            return back()->withErrors([
                'error' => 'Cannot delete invoice. Payment already exists. Please delete payments first.'
            ]);
        }

        DB::transaction(function () use ($invoice) {

            // Delete invoice Items
            InvoiceItem::where('invoice_id', $invoice->id)->delete();

            // Find Journal Entry

            if ($invoice->journal_entry_id) {

                $journal = JournalEntry::with('details')->find($invoice->journal_entry_id);

                if ($journal) {

                    foreach ($journal->details as $detail) {

                        $account = ChartOfAccount::find($detail->account_id);
                        if (!$account) {
                            continue;
                        }

                        $debit = $detail->debit ?? 0;
                        $credit = $detail->credit ?? 0;

                        $balanceChange = 0;

                        switch ($account->account_type) {

                            case 'Asset':
                            case 'Expense':
                                $balanceChange = $debit - $credit;
                                break;

                            case 'Liability':
                            case 'Equity':
                            case 'Income':
                                $balanceChange = $credit - $debit;
                                break;
                        }

                        // Revert previous balance
                        $account->decrement('current_balance', $balanceChange);
                    }

                    // Delete journal details
                    $journal->details()->delete();

                    // Delete journal
                    $journal->delete();
                }
            }

            // Delete invoice
            $invoice->delete();

        });

        return to_route('invoice');
    }


    public function destroy_feture(string $id)
    {
        $invoice = Invoice::with('payments')->findOrFail($id);

        DB::transaction(function () use ($invoice) {

            /**
             * 1️⃣ DELETE PAYMENTS FIRST
             */
            foreach ($invoice->payments as $payment) {

                if ($payment->journal_entry_id) {

                    $journal = JournalEntry::with('details')
                        ->find($payment->journal_entry_id);

                    if ($journal) {

                        foreach ($journal->details as $detail) {

                            $account = ChartOfAccount::find($detail->account_id);
                            if (!$account) continue;

                            $debit  = $detail->debit ?? 0;
                            $credit = $detail->credit ?? 0;

                            $balanceChange = 0;

                            switch ($account->account_type) {
                                case 'Asset':
                                case 'Expense':
                                    $balanceChange = $debit - $credit;
                                    break;

                                case 'Liability':
                                case 'Equity':
                                case 'Income':
                                    $balanceChange = $credit - $debit;
                                    break;
                            }

                            // 🔥 Reverse payment journal
                            $account->decrement('current_balance', $balanceChange);
                        }

                        $journal->details()->delete();
                        $journal->delete();
                    }
                }

                $payment->delete();
            }

            /**
             * 2️⃣ DELETE INVOICE ITEMS
             */
            InvoiceItem::where('invoice_id', $invoice->id)->delete();


            /**
             * 3️⃣ REVERSE INVOICE JOURNAL
             */
            if ($invoice->journal_entry_id) {

                $journal = JournalEntry::with('details')
                    ->find($invoice->journal_entry_id);

                if ($journal) {

                    foreach ($journal->details as $detail) {

                        $account = ChartOfAccount::find($detail->account_id);
                        if (!$account) continue;

                        $debit  = $detail->debit ?? 0;
                        $credit = $detail->credit ?? 0;

                        $balanceChange = 0;

                        switch ($account->account_type) {
                            case 'Asset':
                            case 'Expense':
                                $balanceChange = $debit - $credit;
                                break;

                            case 'Liability':
                            case 'Equity':
                            case 'Income':
                                $balanceChange = $credit - $debit;
                                break;
                        }

                        // 🔥 Reverse invoice journal
                        $account->decrement('current_balance', $balanceChange);
                    }

                    $journal->details()->delete();
                    $journal->delete();
                }
            }

            /**
             * 4️⃣ DELETE INVOICE
             */
            $invoice->delete();
        });

        return to_route('invoice')->with('success', 'Invoice deleted successfully');
    }



    public function downloadPdf($id)
    {
        $invoice = Invoice::with([
            'client',
            'itemDetails.service',
            'payments'
        ])->findOrFail($id);

        //dd($invoice);

        /*
        |--------------------------------------------------------------------------
        | Dynamic Calculation
        |--------------------------------------------------------------------------
        */

        $subtotal = $invoice->itemDetails->sum('total_price');

        $vatPercent = $invoice->vat ?? 0;

        $vatAmount = ($subtotal * $vatPercent) / 100;

        $discount = $invoice->discount ?? 0;

        $grandTotal = ($subtotal + $vatAmount) - $discount;

        $paidAmount = $invoice->payments->sum('amount');

        $dueAmount = max($grandTotal - $paidAmount, 0);

        /*
        |--------------------------------------------------------------------------
        | Status
        |--------------------------------------------------------------------------
        */

        if ($paidAmount <= 0) {

            $status = match ($invoice->status) {
                'draft'   => 'Awaiting for Approve',
                'approved' => 'Approved (Unpaid)',
                default   => 'Unpaid',
            };

        } elseif ($dueAmount <= 0) {

            $status = 'Paid';

        } else {

            $status = 'Partial Paid';
        }

        /*
        |--------------------------------------------------------------------------
        | Assign Values
        |--------------------------------------------------------------------------
        */

        $invoice->subtotal      = $subtotal;
        $invoice->vat_percent   = $vatPercent;
        $invoice->vat           = $vatAmount;
        $invoice->total_amount  = $grandTotal;
        $invoice->paid_amount   = $paidAmount;
        $invoice->due_amount    = $dueAmount;
        $invoice->status        = $status;

        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'))

            // A4 paper
            ->setPaper('a4', 'portrait')

            // DOMPDF options
            ->setOptions([

                // default font size support
                'defaultFont' => 'DejaVu Sans',

                // enable html5 parser
                'isHtml5ParserEnabled' => true,

                // enable php in blade
                'isPhpEnabled' => true,

                // better font rendering
                'isFontSubsettingEnabled' => true,
            ]);

        return $pdf->download('invoice-' . $invoice->invoice_no . '.pdf');
    }
}
