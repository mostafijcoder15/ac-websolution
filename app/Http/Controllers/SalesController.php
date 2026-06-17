<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\Sales;
use App\Models\SalesItem;
use App\Models\ServiceCategory;
use App\Models\Service;
use App\Models\Client;
use App\Models\Vendor;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $salesData = Sales::query()
            ->with([
              'client:id,name',
            ])
            ->withCount('itemsDetails')
            ->latest('id')
            ->paginate(10);

        return Inertia::render('sales/SalesList', [
            'salesData'=> $salesData
        ]);
    }


    private function generateSalesNo()
    {
        $today = Carbon::now();

        $lastId = Sales::max('id') ?? 0;
        $serial = $lastId + 1;

        return 'SN'
            . $today->format('y')   // 26
            . $today->format('m')   // 01
            . $today->format('d')   // 18
            . str_pad($serial, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $serviceCat = ServiceCategory::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $services   = Service::select(
            'id','name','service_type','billing_cycle','category_id'
        )->get();

        $vendors = Vendor::select('id','name')->orderBy('name', 'asc')->get();

        $clients  = Client::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $banks = Bank::select('id','bank_name')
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


        return Inertia::render('sales/CreateSales',[
            'invoice_no' => $this->generateSalesNo(),
            'serviceCat' => $serviceCat,
            'services' => $services,
            'vendors' => $vendors,
            'clients' => $clients,
            'banks'=> $banks,
            'branches'=> $branches,
            'mobileBanking'=> $mobileBanking,
            'mobileAccount'=> $mobileAccount,
            'accounts'=> $accounts,
        ]);
    }

     private function generateJournalNo()
    {
        $lastVoucher = JournalEntry::orderBy('voucher_no','desc')->value('voucher_no');

        if ($lastVoucher) {

            $lastNumber = (int) substr($lastVoucher, -4);
            $newNumber  = $lastNumber + 1;

        } else {

            $newNumber = 1;
        }

        return 'INV-' . date('Y') . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_no'   => 'required|string|max:50|unique:sales,invoice_no',
            'item_type'    => 'required|required|max:30',
            'client_id'    => 'required|exists:clients,id',
            'vendor_id'    => 'required|exists:vendors,id',
            'invoice_date' => 'required|date_format:d-m-Y',
            'status'       => ['required', Rule::in(['pending', 'paid', 'partial'])],
            'payment_type' => 'required|string|max:30',

            'bank_id'      => 'nullable|required_if:payment_type,Card,Bank Deposit,Cheque',
            'branch_id'    => 'nullable|required_with:bank_id',
            'account_no'   => 'nullable|required_with:branch_id',

            'mobile_bank_id' => 'nullable|required_if:payment_type,Mobile Banking',
            'mobile_account_id' => 'nullable|required_with:mobile_bank_id',
            'mobile_account_no' => 'nullable|required_with:mobile_account_id',

            'remarks'      => 'nullable|string|max:255',

            'currency'      => ['required', Rule::in(['BDT', 'USD'])],
            'exchange_rate' => 'nullable|required_if:currency,USD|numeric|min:0',

            'total_amount' => 'required|numeric|min:0',
            'sub_total'    => 'required|numeric|min:0',
            'discount'     => 'nullable|numeric|min:0',
            'vat'          => 'nullable|numeric|min:0',

            'items'              => 'required|array|min:1',
            'items.*.category_id' => 'required|exists:service_categories,id',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',

            'jaccounts' => 'required|array|min:2',
            'jaccounts.*.account_id' => 'required|exists:chart_of_accounts,id',
            'jaccounts.*.debit' => 'nullable|numeric|min:0',
            'jaccounts.*.credit' => 'nullable|numeric|min:0',
            'jaccounts.*.remarks' => 'nullable|string'
        ]);

        $totalDebit  = collect($request->jaccounts)->sum('debit');
        $totalCredit = collect($request->jaccounts)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'jaccounts' => 'Debit and Credit must be equal'
            ]);
        }

        $validated['invoice_date'] = Carbon::createFromFormat(
            'd-m-Y',
            $validated['invoice_date']
        )->format('Y-m-d');

        $validated['total_amount_bdt'] =
            $validated['currency'] === 'USD'
                ? $validated['total_amount'] * $validated['exchange_rate']
                : $validated['total_amount'];

        DB::transaction(function () use ($validated) {

            $salesData = Sales::create([
                'invoice_no'        => $validated['invoice_no'],
                'item_type'         => $validated['item_type'],
                'vendor_id'         => $validated['vendor_id'],
                'client_id'         => $validated['client_id'],
                'invoice_date'      => $validated['invoice_date'],
                'status'            => $validated['status'],
                'payment_type'      => $validated['payment_type'],
                'bank_id'           => $validated['bank_id'],
                'branch_id'         => $validated['branch_id'],
                'account_no'        => $validated['account_no'],
                'mobile_bank_id'    => $validated['mobile_bank_id'],
                'mobile_account_id' => $validated['mobile_account_id'],
                'mobile_account_no' => $validated['mobile_account_no'],
                'remarks'           => $validated['remarks'],
                'currency'          => $validated['currency'],
                'exchange_rate'     => $validated['exchange_rate'] ?? 0,
                'total_amount'      => $validated['total_amount'],
                'total_amount_bdt'  => $validated['total_amount_bdt'],
                'sub_total'         => $validated['sub_total'] ?? 0,
                'discount'          => $validated['discount'] ?? 0,
                'vat'               => $validated['vat'] ?? 0,
            ]);

            foreach ($validated['items'] as $item) {
                SalesItem::create([
                    'sales_id'     => $salesData->id,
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
                'transaction_date' => $validated['invoice_date'],
                'transaction_type' => 'sale',
                'description'      => 'Invoice #' . $validated['invoice_no']
            ]);

            $salesData->update([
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
            ->route('sales')
            ->with('success', 'Sales voucher created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $salesDetails = Sales::with([
                'itemsDetails',
                'vendor:id,name,phone,email,address,country_id',
                'vendor.country',
                'client:id,name,phone,email,address,client_type',
                'bank:id,bank_name',
                'branch:id,name,account_type,account_holder_type',
                'itemsDetails.service',
                'mobileBank:id,bank_name',
                'mobileAccount:id,bank_account_no,account_type'
        ])->findOrFail($id);

        $journal = JournalEntry::with('details.account')->findOrFail($salesDetails->journal_entry_id);

        return inertia('sales/DetailsView', [
            'salesDetails' => $salesDetails,
            'journal' => $journal
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $sales = Sales::with([
              'itemsDetails.service',
              'journalEntry.details'
            ])->findOrFail($id);


        $sales->exchange_rate = $sales->exchange_rate
            ? number_format($sales->exchange_rate, 2, '.', '')
            : null;



        if ($sales->invoice_date) {
            $sales->invoice_date = Carbon::parse(
                $sales->invoice_date
            )->format('d-m-Y');
        }

        $serviceCat = ServiceCategory::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $services   = Service::select(
            'id','name','service_type','billing_cycle','category_id'
        )->get();

        $vendors = Vendor::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $clients  = Client::select('id','name')
            ->orderBy('name', 'asc')
            ->get();

        $banks = Bank::select('id','bank_name')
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

        $sales->items = $sales->itemsDetails->map(function ($row) {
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



        return Inertia::render('sales/EditSales',[
            'sales' => $sales,
            'serviceCat' => $serviceCat,
            'services' => $services,
            'vendors' => $vendors,
            'clients' => $clients,
            'banks'=> $banks,
            'branches'=> $branches,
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
        $updateData = Sales::with('itemsDetails')->findOrFail($id);

        /* ---------------- VALIDATION ---------------- */
        $validated = $request->validate([
            'invoice_no'   =>[
                'required','string','max:50',
                Rule::unique('sales','invoice_no')->ignore($updateData->id),
            ],
            'item_type' => 'required|string|max:30',
            'client_id'    => 'required|exists:clients,id',
            'vendor_id'    => 'required|exists:vendors,id',
            'invoice_date' => 'required|date_format:d-m-Y',
            'status'       => ['required', Rule::in(['pending', 'paid', 'partial'])],
            'payment_type' => 'required|string|max:30',

            'bank_id'      => 'nullable|required_if:payment_type,Card,Bank Deposit,Cheque',
            'branch_id'    => 'nullable|required_with:bank_id',
            'account_no'   => 'nullable|required_with:branch_id',

            'mobile_bank_id' => 'nullable|required_if:payment_type,Mobile Banking',
            'mobile_account_id' => 'nullable|required_with:mobile_bank_id',
            'mobile_account_no' => 'nullable|required_with:mobile_account_id',

            'remarks'      => 'nullable|string|max:255',

            'currency'      => ['required', Rule::in(['BDT', 'USD'])],
            'exchange_rate' => 'nullable|required_if:currency,USD|numeric|min:0',

            'total_amount' => 'required|numeric|min:0',
            'sub_total'    => 'required|numeric|min:0',
            'discount'     => 'nullable|numeric|min:0',
            'vat'          => 'nullable|numeric|min:0',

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

        $totalDebit  = collect($request->jaccounts)->sum('debit');
        $totalCredit = collect($request->jaccounts)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'jaccounts' => 'Debit and Credit must be equal'
            ]);
        }

            /* -------- UPDATE VOUCHER -------- */
        DB::transaction(function () use ($updateData, $validated) {

            $updateData->update([
                'invoice_no'        => $validated['invoice_no'],
                'item_type'         => $validated['item_type'],
                'vendor_id'         => $validated['vendor_id'],
                'client_id'         => $validated['client_id'],
                'invoice_date'      => Carbon::createFromFormat('d-m-Y', $validated['invoice_date']),
                'status'            => $validated['status'],
                'payment_type'      => $validated['payment_type'],
                'bank_id'           => $validated['bank_id'],
                'branch_id'         => $validated['branch_id'],
                'account_no'        => $validated['account_no'],
                'mobile_bank_id'    => $validated['mobile_bank_id'],
                'mobile_account_id' => $validated['mobile_account_id'],
                'mobile_account_no' => $validated['mobile_account_no'],
                'remarks'           => $validated['remarks'],
                'currency'          => $validated['currency'],
                'exchange_rate'     => $validated['exchange_rate'] ?? 0,
                'sub_total'         => $validated['sub_total'] ?? 0,
                'discount'          => $validated['discount'] ?? 0,
                'vat'               => $validated['vat'] ?? 0,
                'total_amount'      => $validated['total_amount'],
                'total_amount_bdt' =>
                    $validated['currency'] === 'USD'
                        ? $validated['total_amount'] * $validated['exchange_rate']
                        : $validated['total_amount'],
            ]);



            $existingIds = $updateData->itemsDetails()->pluck('id')->toArray();
            $incomingIds = collect($validated['items'])->pluck('id')->filter()->toArray();



            $deleteIds = array_diff($existingIds, $incomingIds);

            if (!empty($deleteIds)) {
                SalesItem::whereIn('id', $deleteIds)->delete();
            }

            foreach ($validated['items'] as $item) {

                $data = [
                    'sales_id'    => $updateData->id,
                    'service_id'  => $item['service_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ];

                if (!empty($item['id'])) {
                    // UPDATE existing
                    SalesItem::where('id', $item['id'])
                        ->where('sales_id', $updateData->id)
                        ->update($data);
                } else {
                    // INSERT new
                    SalesItem::create($data);
                }
            }

            /**
             * UPDATE JOURNAL
             */

            $journal = JournalEntry::with('details')->findOrFail($updateData->journal_entry_id);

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

                $account->decrement('current_balance', -$balanceChange); // revert old balance
            }

            // Update journal entry
            $journal->update([
                'transaction_date' => Carbon::createFromFormat('d-m-Y',$validated['invoice_date'])->format('Y-m-d'),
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
            ->route('sales')
            ->with('success', 'Sales updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $sales = Sales::findOrFail($id);

        // Delete Sales Items
        SalesItem::where('sales_id', $sales->id)->delete();

        // Find Journal Entry

        if ($sales->journal_entry_id) {

            $journal = JournalEntry::with('details')->find($sales->journal_entry_id);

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

        // Delete Sales
        $sales->delete();

        return to_route('sales');
    }
}
