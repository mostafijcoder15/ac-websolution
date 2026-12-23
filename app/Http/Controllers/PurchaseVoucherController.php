<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\PurchaseVoucher;
use App\Models\PurchaseDetail;
use App\Models\ServiceCategory;
use App\Models\Service;
use App\Models\Vendor;
use App\Models\Bank;
use App\Http\Controllers\JournalNoGenerator;
use App\Models\BankBranch;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class PurchaseVoucherController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $vouchers = PurchaseVoucher::query()
            ->with([
                'vendor:id,name,country_id',
                'vendor.country:id,name',
                'bank:id,bank_name',
                'branch:id,name,account_holder_type,account_type,bank_account_no',
                'mobileBank:id,bank_name'
                ])
            ->withCount('purchaseDetails')
            ->when($request->filled('voucher_no'), fn($q) =>
                $q->where('voucher_no', 'like', "%{$request->voucher_no}%")
            )
            ->when($request->filled('date_from'), fn($q) =>
                $q->whereDate('voucher_date', '>=', Carbon::hasFormat($request->date_from, 'd-m-Y')
                    ? Carbon::createFromFormat('d-m-Y', $request->date_from)->format('Y-m-d')
                    : $request->date_from)
            )
            ->when($request->filled('date_to'), fn($q) =>
                $q->whereDate('voucher_date', '<=', Carbon::hasFormat($request->date_to, 'd-m-Y')
                    ? Carbon::createFromFormat('d-m-Y', $request->date_to)->format('Y-m-d')
                    : $request->date_to)
            )
            ->when($request->filled('vendor_id'), fn($q) =>
                $q->where('vendor_id', $request->vendor_id)
            )
            ->when($request->filled('payment_type'), fn($q) =>
                $q->where('payment_type', $request->payment_type)
            )
            ->when($request->filled('status'), fn($q) =>
                $q->where('status', $request->status)
            )
            ->when($request->filled('bank_id'), fn($q) =>
                $q->where('bank_id', $request->bank_id)
            )
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        $paymentTypes = PurchaseVoucher::select('payment_type')
            ->distinct()
            ->whereNotNull('payment_type')
            ->orderBy('payment_type')
            ->pluck('payment_type');

        $banks = Bank::select('id', 'bank_name', 'currency_type')
            ->where('bank_type', 'bank')
            ->where('status', 1)
            ->orderBy('bank_name', 'ASC')
            ->get();

        $vendors = Vendor::select('id', 'name')
            ->orderBy('name', 'ASC')
            ->get();

        return Inertia::render('purchase/PurchaseVoucherList', [
            'vouchers' => $vouchers,
            'paymentTypes' => $paymentTypes,
            'banks' => $banks,
            'vendors' => $vendors,
            'filters' => $request->only(['voucher_no', 'date_from', 'date_to', 'vendor_id', 'payment_type', 'status', 'bank_id']),
        ]);
    }

    private function generatePurchaseNo()
    {
        $today = Carbon::now();

        $lastId = PurchaseVoucher::max('id') ?? 0;
        $serial = $lastId + 1;

        return 'PN'
            . $today->format('y')   // 26
            . $today->format('m')   // 01
            . $today->format('d')   // 18
            . str_pad($serial, 3, '0', STR_PAD_LEFT);
    }


    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];
        if (!empty($filters['voucher_no']))   $parts[] = 'Voucher: ' . $filters['voucher_no'];
        if (!empty($filters['date_from']))    $parts[] = 'From: ' . $filters['date_from'];
        if (!empty($filters['date_to']))      $parts[] = 'To: ' . $filters['date_to'];
        if (!empty($filters['vendor_id'])) {
            $vendorName = Vendor::whereKey($filters['vendor_id'])->value('name');
            $parts[] = 'Vendor: ' . ($vendorName ?? $filters['vendor_id']);
        }
        if (!empty($filters['payment_type'])) $parts[] = 'Payment: ' . $filters['payment_type'];
        if (!empty($filters['bank_id'])) {
            $bankName = Bank::whereKey($filters['bank_id'])->value('bank_name');
            $parts[] = 'Bank: ' . ($bankName ?? $filters['bank_id']);
        }
        if (!empty($filters['status']))       $parts[] = 'Status: ' . ucfirst($filters['status']);
        return $parts ? implode(' | ', $parts) : 'All Records';
    }

    private function generateJournalNo()
    {
        return JournalNoGenerator::generate('PV');
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $serviceCat = ServiceCategory::select('id','name')->orderBy('name', 'asc')->get();

        $services   = $services   = Service::select(
            'id','name','service_type','billing_cycle','category_id'
        )->get();

        $vendors    = Vendor::select('id','name')->orderBy('name', 'asc')->get();

        $banks = Bank::select('id','bank_name','currency_type')
            ->where('bank_type','bank')
            ->where('status', 1)
            ->orderBy('bank_name','ASC')
            ->get();

        $branches = BankBranch::select(
                'id',
                'name',
                'bank_id',
                'bank_account_no',
                'account_holder_type',
                'account_type'
            )
            ->where('branch_type', 'branch')
            ->where('status', 1)
            ->orderBy('name','ASC')
            ->get();

        $mobileBanking = Bank::select('id','bank_name')
            ->where('bank_type','mobile_banking')
            ->where('status', 1)
            ->orderBy('bank_name','ASC')
            ->get();

        $mobileAccount = BankBranch::select('id', 'bank_id', 'bank_account_no','account_type')
            ->where('branch_type', 'mobile')
            ->where('status', 1)
            ->orderBy('name','ASC')
            ->get();

        $accounts = ChartOfAccount::where('is_active', 1)
            ->orderBy('account_code')
            ->get([
                'id',
                'account_code',
                'account_name',
                'account_type',
                'parent_id'
            ]);


        return Inertia::render('purchase/CreatePurchase',[
            'purchase_no' => $this->generatePurchaseNo(),
            'serviceCat' => $serviceCat,
            'services' => $services,
            'vendors' => $vendors,
            'banks'=> $banks,
            'branches'=> $branches,
            'mobileBanking'=> $mobileBanking,
            'mobileAccount'=> $mobileAccount,
            'accounts'=> $accounts,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'voucher_no'   => 'required|string|max:50|unique:purchase_vouchers,voucher_no',
            'item_type' => 'required|string|max:30',
            'vendor_id'    => 'required|exists:vendors,id',
            'voucher_date' => 'required|date_format:d-m-Y',
            'status'       => ['required', Rule::in(['pending', 'paid', 'partial'])],
            'payment_type' => ['required', Rule::in(['Cash', 'Cheque', 'Bank Deposit', 'Bank Transfer', 'Card', 'Mobile Banking', 'Dual Currency Card (USD)', 'Other'])],
            'bank_id' => 'nullable|required_if:payment_type,Card,Bank Deposit,Bank Transfer,Cheque,Dual Currency Card (USD)',
            'branch_id' => 'nullable|required_with:bank_id',
            'account_no' => 'nullable|required_with:branch_id',

            'mobile_bank_id' => 'nullable|required_if:payment_type,Mobile Banking',
            'mobile_account_id' => 'nullable|required_with:mobile_bank_id',
            'mobile_account_no' => 'nullable|required_with:mobile_account_id',

            'remarks'      => 'nullable|string|max:255',

            'currency'      => ['required', Rule::in(['BDT', 'USD'])],
            'exchange_rate' => 'nullable|required_if:currency,USD|numeric|min:0.0001',
            'dual_currency_amount' => 'nullable|numeric|min:0',

            'total_amount' => 'required|numeric|min:0',

            'items'              => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',

            'jaccounts' => 'required|array|min:2',
            'jaccounts.*.account_id' => 'required|exists:chart_of_accounts,id',
            'jaccounts.*.debit' => 'nullable|numeric|min:0',
            'jaccounts.*.credit' => 'nullable|numeric|min:0',
            'jaccounts.*.remarks' => 'nullable|string'
        ]);

        // Normalize journal rows: empty/missing debit & credit become 0, so the
        // backend always receives numeric values for sums, DB inserts and
        // balance math.
        $request->merge([
            'jaccounts' => collect($request->input('jaccounts'))
                ->map(function ($row) {
                    $row['debit']  = (float) ($row['debit'] ?? 0);
                    $row['credit'] = (float) ($row['credit'] ?? 0);
                    return $row;
                })->all(),
        ]);

        $totalDebit  = collect($request->jaccounts)->sum('debit');
        $totalCredit = collect($request->jaccounts)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'jaccounts' => 'Debit and Credit must be equal'
            ]);
        }

        $validated['voucher_date'] = Carbon::createFromFormat(
            'd-m-Y',
            $validated['voucher_date']
        )->format('Y-m-d');

        $validated['total_amount_bdt'] =
            $validated['payment_type'] === 'Dual Currency Card (USD)'
                ? $validated['total_amount']
                : ($validated['currency'] === 'USD'
                    ? $validated['total_amount'] * $validated['exchange_rate']
                    : $validated['total_amount']);

        DB::transaction(function () use ($validated) {

            $voucher = PurchaseVoucher::create([
                'voucher_no'        => $validated['voucher_no'],
                'item_type'         => $validated['item_type'],
                'vendor_id'         => $validated['vendor_id'],
                'voucher_date'      => $validated['voucher_date'],
                'status'            => $validated['status'],
                'payment_type'      => $validated['payment_type'],
                'bank_id'           => $validated['bank_id'],
                'branch_id'         => $validated['branch_id'],
                'account_no'        => $validated['account_no'],
                'mobile_bank_id'    => $validated['mobile_bank_id'],
                'mobile_account_id' => $validated['mobile_account_id'],
                'mobile_account_no' => $validated['mobile_account_no'],
                'remarks'           => $validated['remarks'] ?? null,
                'currency'          => $validated['currency'],
                'exchange_rate'     => $validated['exchange_rate'],
                'dual_currency_amount' => $validated['payment_type'] === 'Dual Currency Card (USD)'
                    ? ($validated['dual_currency_amount'] ?? null)
                    : null,
                'total_amount'      => $validated['total_amount'],
                'total_amount_bdt'  => $validated['total_amount_bdt'],
            ]);

            foreach ($validated['items'] as $item) {
                PurchaseDetail::create([
                    'voucher_id'  => $voucher->id,
                    'service_id'  => $item['service_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);
            }

            /**
             * ==========================
             * JOURNAL ENTRY CREATE
             * ==========================
             */

            $journal = JournalEntry::create([
                'voucher_no'       => $this->generateJournalNo(),
                'transaction_date' => $validated['voucher_date'],
                'transaction_type' => 'purchase',
                'description'      => $validated['remarks'] ?? null,
            ]);

            $voucher->update([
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
        });


        return redirect()
            ->route('purchase')
            ->with('success', 'Purchase created successfully.');

    }

    /**
     * Download purchase voucher list as PDF (filter-aware).
     */
    public function downloadListPdf(Request $request)
    {
        $query = PurchaseVoucher::query()
            ->with([
                'vendor:id,name',
                'bank:id,bank_name',
                'branch:id,name',
                'purchaseDetails.service'
            ])
            ->when($request->filled('voucher_no'), fn($q) =>
                $q->where('voucher_no', 'like', "%{$request->voucher_no}%")
            )
            ->when($request->filled('date_from'), fn($q) =>
                $q->whereDate('voucher_date', '>=', Carbon::hasFormat($request->date_from, 'd-m-Y')
                    ? Carbon::createFromFormat('d-m-Y', $request->date_from)->format('Y-m-d')
                    : $request->date_from)
            )
            ->when($request->filled('date_to'), fn($q) =>
                $q->whereDate('voucher_date', '<=', Carbon::hasFormat($request->date_to, 'd-m-Y')
                    ? Carbon::createFromFormat('d-m-Y', $request->date_to)->format('Y-m-d')
                    : $request->date_to)
            )
            ->when($request->filled('vendor_id'), fn($q) =>
                $q->where('vendor_id', $request->vendor_id)
            )
            ->when($request->filled('payment_type'), fn($q) =>
                $q->where('payment_type', $request->payment_type)
            )
            ->when($request->filled('status'), fn($q) =>
                $q->where('status', $request->status)
            )
            ->when($request->filled('bank_id'), fn($q) =>
                $q->where('bank_id', $request->bank_id)
            )
            ->latest('id');

        $vouchers = $query->get();

        // Grand totals
        $grandTotal    = $vouchers->sum('total_amount');
        $grandTotalBdt = $vouchers->sum('total_amount_bdt');

        $filterData = $request->only(['voucher_no', 'date_from', 'date_to', 'vendor_id', 'payment_type', 'status', 'bank_id']);

        $pdf = Pdf::loadView('pdf.purchase-list', [
            'vouchers'      => $vouchers,
            'filters'       => $filterData,
            'generatedAt'   => now()->format('d M Y, h:i A'),
            'grandTotal'    => $grandTotal,
            'grandTotalBdt' => $grandTotalBdt,
            'subtitle'      => $this->buildFilterSubtitle($filterData),
        ])->setPaper('a4', 'landscape');

        $filename = 'purchase-list-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $voucher = PurchaseVoucher::with([
                'vendor:id,name,phone,email,address,country_id',
                'vendor.country:id,name',
                'bank:id,bank_name',
                'branch:id,name,account_holder_type,account_type',
                'purchaseDetails.service',
                'mobileBank:id,bank_name',
                'mobileAccount:id,bank_account_no,account_type'
        ])->findOrFail($id);

        $journal = JournalEntry::with('details.account')->findOrFail($voucher->journal_entry_id);

        return inertia('purchase/DetailsView', [
            'voucher' => $voucher,
            'journal' => $journal
        ]);
    }

    /**
     * Download purchase voucher details as PDF.
     */
    public function downloadDetailsPdf(string $id)
    {
        $voucher = PurchaseVoucher::with([
                'vendor:id,name,phone,email,address,country_id',
                'vendor.country:id,name',
                'bank:id,bank_name',
                'branch:id,name,account_holder_type,account_type,bank_account_no',
                'purchaseDetails.service',
                'mobileBank:id,bank_name',
                'mobileAccount:id,bank_account_no,account_type'
        ])->findOrFail($id);

        $journal = JournalEntry::with('details.account')->findOrFail($voucher->journal_entry_id);

        $totalDebit  = $journal->details->sum('debit');
        $totalCredit = $journal->details->sum('credit');

        $pdf = Pdf::loadView('pdf.purchase-details', [
            'voucher'     => $voucher,
            'journal'     => $journal,
            'totalDebit'  => $totalDebit,
            'totalCredit' => $totalCredit,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle'    => 'Voucher: ' . $voucher->voucher_no . ' | ' . \Carbon\Carbon::parse($voucher->voucher_date)->format('d M Y'),
        ])->setPaper('a4', 'landscape');

        $filename = 'purchase-' . $voucher->voucher_no . '-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {

        $purchase = PurchaseVoucher::with([
            'purchaseDetails.service',
            'journalEntry.details'
        ])->findOrFail($id);

        $purchase->exchange_rate = number_format($purchase->exchange_rate, 2, '.', '');


        if ($purchase->voucher_date) {
            $purchase->voucher_date = Carbon::parse(
                $purchase->voucher_date
            )->format('d-m-Y');
        }

        $serviceCat = ServiceCategory::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $services = $services   = Service::select(
            'id','name','service_type','billing_cycle','category_id'
        )->get();

        $vendors = Vendor::select('id','name')
            ->orderBy('name', 'asc')
            ->get();


        $banks = Bank::select('id','bank_name','currency_type')
            ->where('bank_type','bank')
            ->where('status', 1)
            ->orderBy('bank_name','ASC')
            ->get();

        $branches = BankBranch::select(
                'id',
                'name',
                'bank_id',
                'bank_account_no',
                'account_holder_type',
                'account_type'
            )
            ->where('branch_type', 'branch')
            ->where('status', 1)
            ->orderBy('name','ASC')
            ->get();

        $mobileBanking = Bank::select('id','bank_name')
            ->where('bank_type','mobile_banking')
            ->where('status', 1)
            ->orderBy('bank_name','ASC')
            ->get();

        $mobileAccount = BankBranch::select('id', 'bank_id', 'bank_account_no','account_type')
            ->where('branch_type', 'mobile')
            ->where('status', 1)
            ->orderBy('name','ASC')
            ->get();


        $purchase->items = $purchase->purchaseDetails->map(function ($row) {
            return [
                'id'          => $row->id,
                'category_id' => $row->service?->category_id,
                'service_id'  => $row->service_id,
                'quantity'    => (int) $row->quantity,
                'unit_price'  => (float) $row->unit_price,
            ];
        });

        $accounts = ChartOfAccount::where('is_active', 1)
            ->orderBy('account_code')
            ->get([
                'id',
                'account_code',
                'account_name',
                'account_type',
                'parent_id'
            ]);

        return Inertia::render('purchase/EditPurchase', [
            'purchase'   => $purchase,
            'services'   => $services,
            'serviceCat' => $serviceCat,
            'vendors'    => $vendors,
            'banks'      => $banks,
            'branches'   => $branches,
            'mobileBanking' => $mobileBanking,
            'mobileAccount' => $mobileAccount,
            'accounts' => $accounts,
        ]);


    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $voucher = PurchaseVoucher::with('purchaseDetails')->findOrFail($id);


        //dd($request->all());

        /* ---------------- VALIDATION ---------------- */
        $validated = $request->validate([
            'voucher_no' => [
                'required','string','max:50',
                Rule::unique('purchase_vouchers','voucher_no')->ignore($voucher->id),
            ],
            'item_type' => 'required|string|max:30',
            'vendor_id'    => 'required|exists:vendors,id',
            'voucher_date' => 'required|date_format:d-m-Y',
            'status'       => ['required', Rule::in(['pending','paid','partial'])],
            'payment_type' => ['required', Rule::in(['Cash', 'Cheque', 'Bank Deposit', 'Bank Transfer', 'Card', 'Mobile Banking', 'Dual Currency Card (USD)', 'Other'])],
            'remarks' => 'nullable|string|max:255',

            'bank_id'   => 'nullable|required_if:payment_type,Card,Bank Deposit,Bank Transfer,Cheque,Dual Currency Card (USD)',
            'branch_id' => 'nullable|required_with:bank_id',
            'account_no'=> 'nullable|required_with:branch_id',

            'mobile_bank_id' => 'nullable|required_if:payment_type,Mobile Banking',
            'mobile_account_id' => 'nullable|required_with:mobile_bank_id',
            'mobile_account_no' => 'nullable|required_with:mobile_account_id',

            'currency' => ['required', Rule::in(['BDT','USD'])],
            'exchange_rate' => 'nullable|numeric',
            'dual_currency_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',

            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',

            'jaccounts' => 'required|array|min:2',
            'jaccounts.*.account_id' => 'required|exists:chart_of_accounts,id',
            'jaccounts.*.debit' => 'nullable|numeric|min:0',
            'jaccounts.*.credit' => 'nullable|numeric|min:0',
            'jaccounts.*.remarks' => 'nullable|string'
        ]);

        // Normalize journal rows: empty/missing debit & credit become 0, so the
        // backend always receives numeric values for sums, DB inserts and
        // balance math.
        $request->merge([
            'jaccounts' => collect($request->input('jaccounts'))
                ->map(function ($row) {
                    $row['debit']  = (float) ($row['debit'] ?? 0);
                    $row['credit'] = (float) ($row['credit'] ?? 0);
                    return $row;
                })->all(),
        ]);

        $totalDebit  = collect($request->jaccounts)->sum('debit');
        $totalCredit = collect($request->jaccounts)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'jaccounts' => 'Debit and Credit must be equal'
            ]);
        }

            /* -------- UPDATE VOUCHER -------- */
        DB::transaction(function () use ($voucher, $validated) {

            $voucher->update([
                'voucher_no' => $validated['voucher_no'],
                'item_type' => $validated['item_type'],
                'vendor_id' => $validated['vendor_id'],
                'voucher_date' => Carbon::createFromFormat('d-m-Y', $validated['voucher_date']),
                'status' => $validated['status'],
                'payment_type' => $validated['payment_type'],
                'bank_id' => $validated['bank_id'],
                'branch_id' => $validated['branch_id'],
                'account_no' => $validated['account_no'],
                'mobile_bank_id'    => $validated['mobile_bank_id'],
                'mobile_account_id' => $validated['mobile_account_id'],
                'mobile_account_no' => $validated['mobile_account_no'],
                'remarks' => $validated['remarks'] ?? null,
                'currency' => $validated['currency'],
                'exchange_rate' => $validated['exchange_rate'],
                'dual_currency_amount' => $validated['payment_type'] === 'Dual Currency Card (USD)'
                    ? ($validated['dual_currency_amount'] ?? null)
                    : null,
                'total_amount' => $validated['total_amount'],
                'total_amount_bdt' =>
                    $validated['payment_type'] === 'Dual Currency Card (USD)'
                        ? $validated['total_amount']
                        : ($validated['currency'] === 'USD'
                            ? $validated['total_amount'] * $validated['exchange_rate']
                            : $validated['total_amount']),
            ]);

            $existingIds = $voucher->purchaseDetails()->pluck('id')->toArray();
            $incomingIds = collect($validated['items'])->pluck('id')->filter()->toArray();

            $deleteIds = array_diff($existingIds, $incomingIds);

            if (!empty($deleteIds)) {
                PurchaseDetail::whereIn('id', $deleteIds)->delete();
            }


            foreach ($validated['items'] as $item) {

                $data = [
                    'voucher_id'  => $voucher->id,
                    'service_id'  => $item['service_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ];

                if (!empty($item['id'])) {
                    // UPDATE existing
                    PurchaseDetail::where('id', $item['id'])
                        ->where('voucher_id', $voucher->id)
                        ->update($data);
                } else {
                    // INSERT new
                    PurchaseDetail::create($data);
                }
            }

            /**
             * UPDATE JOURNAL
             */

            $journal = JournalEntry::with('details')->findOrFail($voucher->journal_entry_id);

            // Rollback previous balances
            foreach ($journal->details as $oldDetail) {
                $account = ChartOfAccount::find($oldDetail->account_id);
                if (!$account) continue;

                $balanceChange = 0;
                switch ($account->account_type) {
                    case 'Asset':
                    case 'Expense':
                        $balanceChange = ($oldDetail->credit ?? 0) - ($oldDetail->debit ?? 0);
                        break;
                    case 'Liability':
                    case 'Equity':
                    case 'Income':
                        $balanceChange = ($oldDetail->debit ?? 0) - ($oldDetail->credit ?? 0);
                        break;
                }

                $account->increment('current_balance', $balanceChange * -1);

                //$account->decrement('current_balance', -$balanceChange); // revert old balance
            }

            // Update journal entry
            $journal->update([
                'transaction_date' => Carbon::createFromFormat('d-m-Y',$validated['voucher_date'])->format('Y-m-d'),
                'description' => $validated['remarks'] ?? null,
            ]);

            // Delete old details
            $journal->details()->delete();

            // Add new details and update balances
            foreach ($validated['jaccounts'] as $row) {
                if (($row['debit'] ?? 0) == 0 && ($row['credit'] ?? 0) == 0) continue;

                JournalEntryDetail::create([
                    'journal_entry_id' => $journal->id,
                    'account_id'       => $row['account_id'],
                    'debit'            => $row['debit'] ?? 0,
                    'credit'           => $row['credit'] ?? 0,
                    'remarks'          => $row['remarks'] ?? null,
                ]);

                $account = ChartOfAccount::find($row['account_id']);
                if (!$account) continue;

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

        });



        return redirect()
            ->route('purchase')
            ->with('success', 'Purchase updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $purchase = PurchaseVoucher::findOrFail($id);

        PurchaseDetail::where('voucher_id',$purchase->id)->delete();
        // Find Journal Entry

        if ($purchase->journal_entry_id) {

            $journal = JournalEntry::with('details')->find($purchase->journal_entry_id);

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

        $purchase->delete();

        return to_route('purchase');
    }


    public function vendorStore(Request $request){

        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'nullable|email|max:255',
            'phone'   => 'nullable|string|max:20',
            'status'  => 'nullable|boolean',
            'address' => 'nullable|string',
        ]);

        Vendor::create($validated);


        return redirect()->back()
            ->with('success', 'Vendor created successfully!');
    }
}
