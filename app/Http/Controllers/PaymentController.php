<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\ChartOfAccount;
use App\Http\Controllers\JournalNoGenerator;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\Payment;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Payment::query()
                ->with([
                'bank',
                'branch',
                'mobileBank',
                'mobileAccount'
            ])
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('clients', 'payments.client_id', '=', 'clients.id')
            ->select(
                'payments.*',
                'invoices.invoice_no',
                'clients.name as client_name'
            );

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('invoices.invoice_no', 'like', "%{$request->search}%")
                ->orWhere('clients.name', 'like', "%{$request->search}%");
            });
        }

        if ($request->method) {
            $query->where('payments.payment_method', $request->method);
        }

        $fromDate = null;
        $toDate = null;

        // Handle from_date
        if (!empty($request->from_date)) {
            try {
                // Try to parse date in various formats
                $fromDate = $this->parseDate($request->from_date);
            } catch (\Exception $e) {
                $fromDate = null;
            }
        }

        // Handle to_date
        if (!empty($request->to_date)) {
            try {
                $toDate = $this->parseDate($request->to_date);
            } catch (\Exception $e) {
                $toDate = null;
            }
        }

        // Validate date range
        if ($fromDate && $toDate && $fromDate > $toDate) {
            return back()->with('error', 'From date cannot be greater than to date');
        }

        if ($fromDate && $toDate) {
            $query->whereBetween('payments.payment_date', [$fromDate, $toDate]);
        }

        $payments = $query->latest()
            ->paginate(40);

        return inertia('Invoices/PaymentList', [
            'payments' => $payments,
            'filters' => $request->only('search','method','from_date','to_date'),
        ]);
    }

    private function parseDate($dateString)
    {
        $dateString = trim($dateString);

        // Try different date formats
        $formats = ['d-m-Y', 'Y-m-d', 'm/d/Y', 'd/m/Y'];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $dateString)->format('Y-m-d');
            } catch (\Exception $e) {
                continue;
            }
        }

        // Try Carbon's natural parsing as last resort
        try {
            return Carbon::parse($dateString)->format('Y-m-d');
        } catch (\Exception $e) {
            throw new \Exception("Invalid date format: $dateString");
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function createPayment(string $id)
    {

        $invoice = Invoice::with(['payments', 'client'])->findOrFail($id);

        // Payment is only allowed on approved invoices (approve flow: draft → approved).
        if (in_array($invoice->status, ['draft', 'sent'])) {
            return redirect()
                ->route('invoice')
                ->withErrors(['error' => 'Payment is not allowed. Invoice is not approved yet.']);
        }

        // Calculate paid amount and due amount
        $paidAmount = $invoice->payments->sum('amount');
        $dueAmount  = $invoice->total_amount - $paidAmount;

        // Add calculated values to invoice object
        $invoice->paid_amount = $paidAmount;
        $invoice->due_amount = $dueAmount > 0 ? $dueAmount : 0;

        // Determine payment status
        if ($dueAmount <= 0) {
            $invoice->status = 'paid';
        } elseif ($paidAmount > 0 && $dueAmount > 0) {
            $invoice->status = 'partial';
        } elseif ($invoice->due_date && now()->gt($invoice->due_date) && $dueAmount > 0) {
            $invoice->status = 'overdue';
        } else {
            $invoice->status = 'unpaid';
        }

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
            //->where('account_type', 'Asset')
            ->orderBy('account_code')
            ->get([
                'id',
                'account_code',
                'account_name',
                'account_type',
                'parent_id'
            ]);
        return Inertia::render('Invoices/PaymentCreate',[
            'invoice' => $invoice,
            'clients' => $clients,
            'banks'=> $banks,
            'branches'=> $branches,
            'mobileBanking'=> $mobileBanking,
            'mobileAccount'=> $mobileAccount,
            'accounts' => $accounts
        ]);
    }

    private function generateJournalNo()
    {
        return JournalNoGenerator::generate('RC');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'client_id'  => 'required|exists:clients,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date_format:d-m-Y',
            'payment_method' => 'required|string',
            'notes'       => 'nullable|string',

            // [ADD] virtual channel for Remittance (frontend-only, not a DB column).
            // payment_method stays 'Remittance'; money still lands in bank_* OR mobile_*
            // columns, so every existing row/report keeps working.
            'remittance_type' => 'nullable|string|in:Bank,Mobile Wallet',

            // [CHANGE-backward-compatible] bank required for classic bank methods (unchanged)
            // + Remittance+Bank channel. The 3rd clause preserves OLD behaviour:
            // old Remittance submits (no remittance_type, no mobile data) still require bank.
            'bank_id'      => ['nullable', Rule::requiredIf(fn () => in_array($request->payment_method, ['Card', 'Bank Deposit', 'Cheque', 'Bank Transfer'])
                || ($request->payment_method === 'Remittance' && $request->remittance_type === 'Bank')
                || ($request->payment_method === 'Remittance' && empty($request->remittance_type) && empty($request->mobile_bank_id)))],
            'branch_id'    => 'nullable|required_with:bank_id',
            'account_no'   => 'nullable|required_with:branch_id',

            // [CHANGE-backward-compatible] mobile required for Mobile Banking (unchanged)
            // + Remittance+Mobile Wallet channel.
            'mobile_bank_id' => ['nullable', Rule::requiredIf(fn () => $request->payment_method === 'Mobile Banking'
                || ($request->payment_method === 'Remittance' && $request->remittance_type === 'Mobile Wallet'))],
            'mobile_account_id' => 'nullable|required_with:mobile_bank_id',
            'mobile_account_no' => 'nullable|required_with:mobile_account_id',

            'jaccounts' => 'required|array|min:2',
            'jaccounts.*.account_id' => 'required|exists:chart_of_accounts,id',
            'jaccounts.*.debit' => 'nullable|numeric|min:0',
            'jaccounts.*.credit' => 'nullable|numeric|min:0',
            'jaccounts.*.remarks' => 'nullable|string'

        ]);

        // Normalize entries: empty/missing debit & credit become 0, so the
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

        $invoice = Invoice::findOrFail($request->invoice_id);

        // Payment is only allowed on approved invoices (approve flow: draft → approved).
        if (in_array($invoice->status, ['draft', 'sent'])) {
            return back()->withErrors([
                'error' => 'Payment is not allowed. Invoice is not approved yet.'
            ]);
        }

        //  Calculate current due
        $paid = $invoice->payments()->sum('amount');
        $due  = $invoice->total_amount - $paid;

        if ($request->amount > $due) {
            return back()->withErrors('Amount exceeds due');
        }

        $totalDebit  = collect($request->jaccounts)->sum('debit');
        $totalCredit = collect($request->jaccounts)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'jaccounts' => 'Debit and Credit must be equal'
            ]);
        }

        $validated['payment_date'] = Carbon::createFromFormat(
            'd-m-Y',
            $validated['payment_date']
        )->format('Y-m-d');

        DB::transaction(function () use ($validated, $invoice, $request) {

            $payment = Payment::create([
                'invoice_id'        => $invoice->id,
                'client_id'         => $request->client_id,
                'amount'            => $validated['amount'],
                'payment_date'      => $validated['payment_date'],
                'payment_method'    => $validated['payment_method'],
                'bank_id'           => $validated['bank_id'],
                'branch_id'         => $validated['branch_id'],
                'account_no'        => $validated['account_no'],
                'mobile_bank_id'    => $validated['mobile_bank_id'],
                'mobile_account_id' => $validated['mobile_account_id'],
                'mobile_account_no' => $validated['mobile_account_no'],
                'notes'             => $validated['notes'] ?? null,
                //'reference_no'   => $request->reference_no,
            ]);

            // Update Invoice Status
            $newPaid = $invoice->payments()->sum('amount');

            if ($newPaid >= $invoice->total_amount) {
                $invoice->status = 'paid';
            } else {
                $invoice->status = 'partial';
            }

            $invoice->save();

            /**
             * ==========================
             * JOURNAL ENTRY CREATE
             * ==========================
             */

            $journal = JournalEntry::create([
                'voucher_no'       => $this->generateJournalNo(),
                'transaction_date' => $validated['payment_date'],
                'transaction_type' => 'receipt',
                'description'      => $validated['notes'] ?? null
            ]);

            $payment->update([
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
            ->route('index')
            ->with('success', 'Receive payment added successfully.');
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

    public function editPayment($id)
    {
        $payment = Payment::with([
            'invoice.payments',
            'invoice.client',
            'journalEntry.details'
        ])->findOrFail($id);

        $invoice = $payment->invoice;

        // calculate paid & due (exclude current payment)
        $paidAmount = $invoice->payments
            ->where('id', '!=', $payment->id)
            ->sum('amount');

        $dueAmount = $invoice->total_amount - $paidAmount;

        $invoice->paid_amount = $paidAmount;
        $invoice->due_amount  = $dueAmount > 0 ? $dueAmount : 0;

        return Inertia::render('Invoices/PaymentEdit', [
            'payment' => $payment,
            'invoice' => $invoice,
            'clients' => Client::select('id','name')->orderBy('name')->get(),
            'banks' => Bank::where('bank_type','bank')->where('status',1)->get(['id','bank_name']),
            'branches' => BankBranch::where('branch_type','branch')->where('status',1)->get(),
            'mobileBanking' => Bank::where('bank_type','mobile_banking')->where('status',1)->get(['id','bank_name']),
            'mobileAccount' => BankBranch::where('branch_type','mobile')->where('status',1)->get(),
            'accounts' => ChartOfAccount::where('is_active',1)
                //->where('account_type','Asset')
                ->orderBy('account_code')
                ->get(['id','account_code','account_name','account_type','parent_id'])
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'client_id'  => 'required|exists:clients,id',
            'amount'     => 'required|numeric|min:0.01',
            'payment_date' => 'required|date_format:d-m-Y',
            'payment_method' => 'required|string',
            'notes'       => 'nullable|string',

            // [ADD] same virtual Remittance channel as store() (not a DB column)
            'remittance_type' => 'nullable|string|in:Bank,Mobile Wallet',

            // [CHANGE-backward-compatible] same logic as store()
            'bank_id'      => ['nullable', Rule::requiredIf(fn () => in_array($request->payment_method, ['Card', 'Bank Deposit', 'Cheque', 'Bank Transfer'])
                || ($request->payment_method === 'Remittance' && $request->remittance_type === 'Bank')
                || ($request->payment_method === 'Remittance' && empty($request->remittance_type) && empty($request->mobile_bank_id)))],
            'branch_id'    => 'nullable|required_with:bank_id',
            'account_no'   => 'nullable|required_with:branch_id',

            'mobile_bank_id' => ['nullable', Rule::requiredIf(fn () => $request->payment_method === 'Mobile Banking'
                || ($request->payment_method === 'Remittance' && $request->remittance_type === 'Mobile Wallet'))],
            'mobile_account_id' => 'nullable|required_with:mobile_bank_id',
            'mobile_account_no' => 'nullable|required_with:mobile_account_id',

            'jaccounts' => 'required|array|min:2',
            'jaccounts.*.account_id' => 'required|exists:chart_of_accounts,id',
            'jaccounts.*.debit' => 'nullable|numeric|min:0',
            'jaccounts.*.credit' => 'nullable|numeric|min:0',
            'jaccounts.*.remarks' => 'nullable|string'

        ]);

        // Normalize entries: empty/missing debit & credit become 0, so the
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

        $payment = Payment::findOrFail($id);

        $invoice = $payment->invoice;

        $paid = $invoice->payments()
            ->where('id', '!=', $payment->id)
            ->sum('amount');

        $due = $invoice->total_amount - $paid;

        $maxAllowed = $due + $payment->amount;

        if ($due <= 0 && $validated['amount'] > $payment->amount) {
            return back()->withErrors([
                'amount' => 'Invoice already fully paid'
            ]);
        }

        if ($validated['amount'] > $maxAllowed) {
            return back()->withErrors([
                'amount' => 'Amount exceeds allowed limit'
            ]);
        }

        $totalDebit  = collect($request->jaccounts)->sum('debit');
        $totalCredit = collect($request->jaccounts)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'jaccounts' => 'Debit and Credit must be equal'
            ]);
        }

        $validated['payment_date'] = Carbon::createFromFormat(
            'd-m-Y',
            $validated['payment_date']
        )->format('Y-m-d');

        DB::transaction(function () use ($validated, $payment) {

            $payment->update([
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                //'reference_no' => $validated['reference_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'bank_id' => $validated['bank_id'] ?? null,
                'branch_id' => $validated['branch_id'] ?? null,
                'account_no' => $validated['account_no'] ?? null,
                'mobile_bank_id' => $validated['mobile_bank_id'] ?? null,
                'mobile_account_id' => $validated['mobile_account_id'] ?? null,
                'mobile_account_no' => $validated['mobile_account_no'] ?? null,
            ]);

            /**
             * UPDATE JOURNAL
             */

            $journal = JournalEntry::with('details')->findOrFail($payment->journal_entry_id);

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
                'transaction_date' => $validated['payment_date'],
                'description' => $validated['notes'] ?? null,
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
            ->route('index')
            ->with('success', 'Receive payment updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $payment = Payment::with('invoice')->findOrFail($id);

        $invoice = $payment->invoice;

        // total paid excluding this payment
        $paidWithoutThis = $invoice->payments()
            ->where('id', '!=', $payment->id)
            ->sum('amount');

        $newDue = $invoice->total_amount - $paidWithoutThis;

        //  If deleting this payment breaks "full paid status"
        if ($paidWithoutThis >= $invoice->total_amount) {
            return back()->withErrors([
                'error' => 'Cannot delete this receive payment because invoice is already fully paid.'
            ]);
        }


        DB::transaction(function () use ($payment) {

            /**
             *  REVERSE PAYMENT JOURNAL
             */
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

                        //  Reverse effect
                        $account->decrement('current_balance', $balanceChange);
                    }

                    // delete journal
                    $journal->details()->delete();
                    $journal->delete();
                }
            }

            /**
             *  DELETE PAYMENT
             */
            $payment->delete();
        });

        return back()->with('success', 'Receive payment deleted successfully');
    }
}
