<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\ChartOfAccount;
use App\Http\Controllers\JournalNoGenerator;


class JournalEntryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $fromDate = null;
        $toDate = null;

        // Parse Dates
        if ($request->filled('from_date')) {
            try {
                $fromDate = $this->parseDate($request->from_date);
            } catch (\Exception $e) {
                $fromDate = null;
            }
        }

        if ($request->filled('to_date')) {
            try {
                $toDate = $this->parseDate($request->to_date);
            } catch (\Exception $e) {
                $toDate = null;
            }
        }

        // Validate Date Range
        if ($fromDate && $toDate && $fromDate > $toDate) {
            return back()->with('error', 'From date cannot be greater than to date');
        }

        $journals = JournalEntry::query()
            ->withSum('details as total_debit', 'debit')
            ->withSum('details as total_credit', 'credit')

            ->when($request->filled('voucher_no'), function ($q) use ($request) {
                $q->where('voucher_no', 'like', '%' . $request->voucher_no . '%');
            })

            ->when($request->filled('transaction_type'), function ($q) use ($request) {
                $q->where('transaction_type', $request->transaction_type);
            })

            ->when($fromDate && $toDate, function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('transaction_date', [$fromDate, $toDate]);
            })

            ->when($fromDate && !$toDate, function ($q) use ($fromDate) {
                $q->whereDate('transaction_date', '>=', $fromDate);
            })

            ->when(!$fromDate && $toDate, function ($q) use ($toDate) {
                $q->whereDate('transaction_date', '<=', $toDate);
            })

            ->orderByDesc('transaction_date')
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('Journal/Index', [
            'journals' => $journals,
            'filters' => $request->only([
                'voucher_no',
                'transaction_type',
                'from_date',
                'to_date',
            ]),
        ]);
    }

    /**
     * Download journal entries list as PDF (filter-aware).
     */
    public function downloadPdf(Request $request)
    {
        $fromDate = $request->from_date ? $this->parseDate($request->from_date) : null;
        $toDate   = $request->to_date   ? $this->parseDate($request->to_date)   : null;

        $query = JournalEntry::query()
            ->with(['details.account'])
            ->withSum('details as total_debit', 'debit')
            ->withSum('details as total_credit', 'credit')
            ->when($request->filled('voucher_no'), fn($q) =>
                $q->where('voucher_no', 'like', '%' . $request->voucher_no . '%')
            )
            ->when($request->filled('transaction_type'), fn($q) =>
                $q->where('transaction_type', $request->transaction_type)
            )
            ->when($fromDate, fn($q) => $q->whereDate('transaction_date', '>=', $fromDate))
            ->when($toDate,   fn($q) => $q->whereDate('transaction_date', '<=', $toDate))
            ->orderByDesc('transaction_date');

        $journals    = $query->get();
        $totalDebit  = $journals->sum('total_debit');
        $totalCredit = $journals->sum('total_credit');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.journal-list', [
            'journals'   => $journals,
            'filters'    => $request->only(['voucher_no', 'transaction_type', 'from_date', 'to_date']),
            'generatedAt'=> now()->format('d M Y, h:i A'),
            'totalDebit' => $totalDebit,
            'totalCredit'=> $totalCredit,
            'subtitle'   => $this->buildFilterSubtitle($request->only(['voucher_no', 'transaction_type', 'from_date', 'to_date'])),
        ])->setPaper('a4', 'landscape');

        $filename = 'journal-entries-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Download a single journal entry with line-item details as PDF.
     */
    public function downloadDetailsPdf(string $id)
    {
        $journal = JournalEntry::with('details.account')
            ->withSum('details as total_debit', 'debit')
            ->withSum('details as total_credit', 'credit')
            ->findOrFail($id);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.journal-details', [
            'journal'     => $journal,
            'totalDebit'  => $journal->total_debit,
            'totalCredit' => $journal->total_credit,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle'    => $journal->voucher_no . ' | ' . \Carbon\Carbon::parse($journal->transaction_date)->format('d M Y'),
        ])->setPaper('a4', 'portrait');

        $filename = 'journal-' . $journal->voucher_no . '-' . now()->format('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];
        if (!empty($filters['voucher_no']))   $parts[] = 'Journal: ' . $filters['voucher_no'];
        if (!empty($filters['transaction_type'])) $parts[] = 'Type: ' . ucfirst($filters['transaction_type']);
        if (!empty($filters['from_date']))    $parts[] = 'From: ' . $filters['from_date'];
        if (!empty($filters['to_date']))      $parts[] = 'To: ' . $filters['to_date'];
        return $parts ? implode(' | ', $parts) : 'All Records';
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


    private function generateJournalNo()
    {
        return JournalNoGenerator::generate('JV');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $accounts = ChartOfAccount::where('is_active', 1)
        ->orderBy('account_code')
        ->get([
            'id',
            'account_code',
            'account_name',
            'account_type',
            'parent_id'
        ]);

        return Inertia::render('Journal/Create', [
            'accounts' => $accounts,
            'voucher_no' => $this->generateJournalNo(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */




    public function store(Request $request)
    {
        $request->validate([
            'voucher_no' => 'required|unique:journal_entries,voucher_no',

            'transaction_date' => 'required|date_format:d-m-Y',
            'transaction_type' => 'required|string',

            'description' => 'nullable|string',

            'entries' => 'required|array|min:2',

            'entries.*.account_id' => 'required|exists:chart_of_accounts,id',

            'entries.*.debit' => 'nullable|numeric|min:0',

            'entries.*.credit' => 'nullable|numeric|min:0',

            'entries.*.remarks' => 'nullable|string'
        ]);

        // Normalize entries: empty/missing debit & credit become 0, so the
        // backend always receives numeric values for quality-rule checks,
        // DB inserts and balance math.
        $request->merge([
            'entries' => collect($request->input('entries'))
                ->map(function ($row) {
                    $row['debit']  = (float) ($row['debit'] ?? 0);
                    $row['credit'] = (float) ($row['credit'] ?? 0);
                    return $row;
                })->all(),
        ]);
        $totalDebit  = collect($request->entries)->sum('debit');
        $totalCredit = collect($request->entries)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'entries' => 'Debit and Credit must be equal'
            ]);
        }

        DB::beginTransaction();

        try {

            $journal = JournalEntry::create([
                'voucher_no'       => $request->voucher_no,
                'transaction_date' => date('Y-m-d', strtotime($request->transaction_date)),
                'transaction_type' => $request->transaction_type,
                'description'      => $request->description,
            ]);

            foreach ($request->entries as $row) {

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

             DB::commit();

            return redirect()
                ->route('journal_entries')
                ->with('success', 'Journal Entry created successfully');

        } catch (\Exception $e) {

            DB::rollBack();

            return back()->withErrors([
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // Fetch the journal entry with details and related accounts
        $journal = JournalEntry::with('details.account')->findOrFail($id);

        return Inertia::render('Journal/DetailsView', [
            'journal' => $journal,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $journal = JournalEntry::with('details')->findOrFail($id);

        if ($journal->transaction_date) {
            $journal->transaction_date = Carbon::parse(
                $journal->transaction_date
            )->format('d-m-Y');
        }

        $accounts = ChartOfAccount::where('is_active', 1)
        ->orderBy('account_code')
        ->get([
            'id',
            'account_code',
            'account_name',
            'account_type',
            'parent_id'
        ]);

        return Inertia::render('Journal/Edit', [
            'accounts' => $accounts,
            //'voucher_no' => $this->generateJournalNo(),
            'journal' => $journal,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'voucher_no' => 'required|unique:journal_entries,voucher_no,' . $id,
            'transaction_date' => 'required|date_format:d-m-Y',
            'transaction_type' => 'required|string',
            'description' => 'nullable|string',
            'entries' => 'required|array|min:2',
            'entries.*.account_id' => 'required|exists:chart_of_accounts,id',
            'entries.*.debit' => 'nullable|numeric|min:0',
            'entries.*.credit' => 'nullable|numeric|min:0',
            'entries.*.remarks' => 'nullable|string'
        ]);

        // Normalize entries: empty/missing debit & credit become 0, so the
        // backend always receives numeric values for quality-rule checks,
        // DB inserts and balance math.
        $request->merge([
            'entries' => collect($request->input('entries'))
                ->map(function ($row) {
                    $row['debit']  = (float) ($row['debit'] ?? 0);
                    $row['credit'] = (float) ($row['credit'] ?? 0);
                    return $row;
                })->all(),
        ]);

        $totalDebit  = collect($request->entries)->sum('debit');
        $totalCredit = collect($request->entries)->sum('credit');

        if ($totalDebit != $totalCredit) {
            return back()->withErrors([
                'entries' => 'Debit and Credit must be equal'
            ]);
        }

        DB::beginTransaction();

        try {
            $journal = JournalEntry::findOrFail($id);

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
                'voucher_no'       => $request->voucher_no,
                'transaction_date' => date('Y-m-d', strtotime($request->transaction_date)),
                'transaction_type' => $request->transaction_type,
                'description'      => $request->description,
            ]);

            // Delete old details
            $journal->details()->delete();

            // Add new details and update balances
            foreach ($request->entries as $row) {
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

            DB::commit();

            return redirect()
                ->route('journal_entries')
                ->with('success', 'Journal Entry updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::beginTransaction();

        try {
            $journal = JournalEntry::with('details')->findOrFail($id);

            // Revert balances
            foreach ($journal->details as $detail) {
                $account = ChartOfAccount::find($detail->account_id);
                if (!$account) continue;

                $balanceChange = 0;
                switch ($account->account_type) {
                    case 'Asset':
                    case 'Expense':
                        $balanceChange = ($detail->debit ?? 0) - ($detail->credit ?? 0);
                        break;
                    case 'Liability':
                    case 'Equity':
                    case 'Income':
                        $balanceChange = ($detail->credit ?? 0) - ($detail->debit ?? 0);
                        break;
                }

                // Revert the previous change
                $account->decrement('current_balance', $balanceChange);
            }

            // Delete details
            $journal->details()->delete();

            // Delete journal
            $journal->delete();

            DB::commit();

            return redirect()
                ->route('journal_entries')
                ->with('success', 'Journal Entry deleted successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
