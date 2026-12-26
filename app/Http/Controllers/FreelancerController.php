<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Freelancer;
use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Services\JournalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FreelancerController extends Controller
{
    /**
     * Freelancer report (listing with optional filters).
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $projectType = $request->input('project_type');
        $status = $request->input('status');

        $freelancers = Freelancer::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('project_name', 'like', "%{$search}%");
                });
            })
            ->when($projectType, fn ($query, $projectType) => $query->where('project_type', $projectType))
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', (int) $status))
            ->latest()
            ->paginate(40)
            ->withQueryString();

        $paymentTotals = JournalEntryDetail::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_details.journal_entry_id')
            ->whereIn('journal_entries.freelancer_id', $freelancers->getCollection()->pluck('id'))
            ->groupBy('journal_entries.freelancer_id')
            ->selectRaw('journal_entries.freelancer_id, SUM(journal_entry_details.debit) as total')
            ->pluck('total', 'freelancer_id');

        $freelancers->getCollection()->transform(function ($freelancer) use ($paymentTotals) {
            $freelancer->setAttribute('total_payment', (float) ($paymentTotals[$freelancer->id] ?? 0));
            return $freelancer;
        });

        return Inertia::render('freelancer/FreelancerReport', [
            'freelancers' => $freelancers,
            'filters' => [
                'search' => $search,
                'project_type' => $projectType,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Show the freelancer payment (accounting entry) page.
     */
    public function payment()
    {
        $freelancers = Freelancer::orderBy('name')
            ->get(['id', 'name', 'phone', 'project_name', 'status']);

        $accounts = ChartOfAccount::where('is_active', 1)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_name', 'account_type', 'parent_id']);

        return Inertia::render('freelancer/PaymentFreelancer', [
            'freelancers' => $freelancers,
            'accounts' => $accounts,
            'voucher_no' => JournalNoGenerator::generateSimple('FP-' . date('Y'), 3),
            'created_freelancer_id' => session('created_freelancer_id'),
        ]);
    }

    /**
     * Save the freelancer payment as a journal entry.
     */
    public function paymentStore(Request $request, JournalService $journalService)
    {
        $request->validate([
            'freelancer_id' => 'required|exists:freelancers,id',
            'transaction_date' => 'required|date_format:d-m-Y',
            'voucher_no' => 'required|unique:journal_entries,voucher_no',
            'description' => 'nullable|string',
            'entries' => 'required|array|min:2',
            'entries.*.account_id' => 'required|exists:chart_of_accounts,id',
            'entries.*.debit' => 'nullable|numeric|min:0',
            'entries.*.credit' => 'nullable|numeric|min:0',
            'entries.*.remarks' => 'nullable|string',
        ]);

        $entries = collect($request->input('entries'))
            ->map(function ($row) {
                $row['debit'] = (float) ($row['debit'] ?? 0);
                $row['credit'] = (float) ($row['credit'] ?? 0);
                return $row;
            })
            ->filter(fn ($row) => $row['debit'] > 0 || $row['credit'] > 0)
            ->values();

        if ($entries->count() < 2) {
            return back()->withErrors(['entries' => 'Please add at least two account lines with debit or credit.']);
        }

        if (round($entries->sum('debit'), 2) !== round($entries->sum('credit'), 2)) {
            return back()->withErrors(['entries' => 'Debit and Credit must be equal.']);
        }

        if ($entries->sum('debit') <= 0) {
            return back()->withErrors(['entries' => 'Total amount must be greater than 0.']);
        }

        $freelancer = Freelancer::findOrFail($request->freelancer_id);

        $accounts = ChartOfAccount::whereIn('id', $entries->pluck('account_id')->unique())
            ->get()
            ->keyBy('id');

        $lines = $entries->map(function ($row) use ($accounts, $freelancer) {
            return [
                'account_code' => $accounts[$row['account_id']]->account_code,
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'remarks' => $row['remarks'] ?: 'Freelancer Payment - ' . $freelancer->name,
            ];
        })->all();

        $description = $request->filled('description')
            ? $request->description
            : 'Freelancer Payment - ' . $freelancer->name;

        try {
            DB::transaction(function () use ($journalService, $request, $description, $lines, $freelancer) {
                $journal = $journalService->createEntry(
                    transactionType: 'payment',
                    description: $description,
                    lines: $lines,
                    voucherNo: $request->voucher_no,
                    transactionDate: date('Y-m-d', strtotime($request->transaction_date)),
                );

                $journal->update(['freelancer_id' => $freelancer->id]);
            });
        } catch (\Exception $e) {
            return back()->withErrors(['entries' => $e->getMessage()]);
        }

        return redirect()
            ->route('freelancer.payment-report')
            ->with('success', 'Freelancer payment journal entry created successfully.');
    }

    /**
     * Freelancer payment report (listing with filters).
     */
    public function paymentReport(Request $request)
    {
        $journals = $this->paymentReportQuery($request)
            ->paginate(40)
            ->withQueryString();

        $freelancers = Freelancer::orderBy('name')->get(['id', 'name']);

        return Inertia::render('freelancer/PaymentFreelancerReport', [
            'journals' => $journals,
            'freelancers' => $freelancers,
            'filters' => $request->only(['search', 'freelancer_id', 'from_date', 'to_date']),
        ]);
    }

    /**
     * Download freelancer payment report as PDF (filter-aware).
     */
    public function paymentReportPdf(Request $request)
    {
        $journals = $this->paymentReportQuery($request)->get();

        $filters = $request->only(['search', 'freelancer_id', 'from_date', 'to_date']);

        $parts = [];
        if (!empty($filters['search'])) $parts[] = 'Search: ' . $filters['search'];
        if (!empty($filters['freelancer_id'])) {
            $name = Freelancer::find($filters['freelancer_id'])?->name;
            if ($name) $parts[] = 'Freelancer: ' . $name;
        }
        if (!empty($filters['from_date'])) $parts[] = 'From: ' . $filters['from_date'];
        if (!empty($filters['to_date'])) $parts[] = 'To: ' . $filters['to_date'];

        $pdf = Pdf::loadView('pdf.freelancer-payment-report', [
            'journals' => $journals,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'totalDebit' => $journals->sum('total_debit'),
            'totalCredit' => $journals->sum('total_credit'),
            'subtitle' => $parts ? implode(' | ', $parts) : 'All Records',
        ])->setPaper('a4', 'landscape');

        $filename = 'freelancer-payment-report-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Show freelancer payment details page.
     */
    public function paymentShow(string $id)
    {
        $journal = JournalEntry::with(['freelancer', 'details.account'])->findOrFail($id);

        if (!$this->isFreelancerPayment($journal)) {
            abort(404);
        }

        return Inertia::render('freelancer/PaymentDetails', [
            'journal' => $journal,
        ]);
    }

    /**
     * Download freelancer payment details as PDF.
     */
    public function paymentDetailsPdf(string $id)
    {
        $journal = JournalEntry::with(['freelancer', 'details.account'])->findOrFail($id);

        if (!$this->isFreelancerPayment($journal)) {
            abort(404);
        }

        $totalDebit = $journal->details->sum('debit');
        $totalCredit = $journal->details->sum('credit');
        $journalDate = $journal->transaction_date
            ? Carbon::parse($journal->transaction_date)->format('d-m-Y')
            : '';

        $pdf = Pdf::loadView('pdf.journal-details', [
            'journal' => $journal,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'subtitle' => $journal->voucher_no . ' | ' . ($journal->freelancer?->name ?? 'Freelancer Payment') . ' | ' . $journalDate,
        ])->setPaper('a4', 'portrait');

        $filename = 'freelancer-payment-' . $journal->voucher_no . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Show the edit form for a freelancer payment.
     */
    public function editPayment(string $id)
    {
        $journal = JournalEntry::with(['details'])->findOrFail($id);

        if (!$this->isFreelancerPayment($journal)) {
            abort(404);
        }

        $journal->transaction_date = $journal->transaction_date
            ? Carbon::parse($journal->transaction_date)->format('d-m-Y')
            : '';

        $freelancers = Freelancer::orderBy('name')
            ->get(['id', 'name', 'phone', 'project_name', 'status']);

        $accounts = ChartOfAccount::where('is_active', 1)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_name', 'account_type', 'parent_id']);

        return Inertia::render('freelancer/PaymentFreelancer', [
            'freelancers' => $freelancers,
            'accounts' => $accounts,
            'voucher_no' => $journal->voucher_no,
            'journal' => $journal,
            'created_freelancer_id' => null,
        ]);
    }

    /**
     * Update a freelancer payment journal entry.
     */
    public function updatePayment(Request $request, string $id)
    {
        $journal = JournalEntry::with('details')->findOrFail($id);

        if (!$this->isFreelancerPayment($journal)) {
            abort(404);
        }

        $request->validate([
            'freelancer_id' => 'required|exists:freelancers,id',
            'transaction_date' => 'required|date_format:d-m-Y',
            'voucher_no' => 'required|unique:journal_entries,voucher_no,' . $journal->id,
            'description' => 'nullable|string',
            'entries' => 'required|array|min:2',
            'entries.*.account_id' => 'required|exists:chart_of_accounts,id',
            'entries.*.debit' => 'nullable|numeric|min:0',
            'entries.*.credit' => 'nullable|numeric|min:0',
            'entries.*.remarks' => 'nullable|string',
        ]);

        $entries = collect($request->input('entries'))
            ->map(function ($row) {
                $row['debit'] = (float) ($row['debit'] ?? 0);
                $row['credit'] = (float) ($row['credit'] ?? 0);
                return $row;
            })
            ->filter(fn ($row) => $row['debit'] > 0 || $row['credit'] > 0)
            ->values();

        if ($entries->count() < 2) {
            return back()->withErrors(['entries' => 'Please add at least two account lines with debit or credit.']);
        }

        if (round($entries->sum('debit'), 2) !== round($entries->sum('credit'), 2)) {
            return back()->withErrors(['entries' => 'Debit and Credit must be equal.']);
        }

        if ($entries->sum('debit') <= 0) {
            return back()->withErrors(['entries' => 'Total amount must be greater than 0.']);
        }

        $freelancer = Freelancer::findOrFail($request->freelancer_id);

        $accounts = ChartOfAccount::whereIn('id', $entries->pluck('account_id')->unique())
            ->get()
            ->keyBy('id');

        $lines = $entries->map(function ($row) use ($accounts, $freelancer) {
            return [
                'account_id' => $row['account_id'],
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'remarks' => $row['remarks'] ?: 'Freelancer Payment - ' . $freelancer->name,
            ];
        })->all();

        $description = $request->filled('description')
            ? $request->description
            : 'Freelancer Payment - ' . $freelancer->name;

        try {
            DB::transaction(function () use ($journal, $request, $description, $lines, $freelancer) {
                $this->reverseJournalBalances($journal);
                $journal->details()->delete();

                $journal->update([
                    'voucher_no' => $request->voucher_no,
                    'transaction_date' => date('Y-m-d', strtotime($request->transaction_date)),
                    'description' => $description,
                    'freelancer_id' => $freelancer->id,
                ]);

                $this->applyJournalLines($journal, $lines);
            });
        } catch (\Exception $e) {
            return back()->withErrors(['entries' => $e->getMessage()]);
        }

        return redirect()
            ->route('freelancer.payment-report')
            ->with('success', 'Freelancer payment updated successfully.');
    }

    /**
     * Delete a freelancer payment journal entry and reverse balances.
     */
    public function destroyPayment(string $id)
    {
        $journal = JournalEntry::with('details')->findOrFail($id);

        if (!$this->isFreelancerPayment($journal)) {
            abort(404);
        }

        try {
            DB::transaction(function () use ($journal) {
                $this->reverseJournalBalances($journal);
                $journal->details()->delete();
                $journal->delete();
            });
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('freelancer.payment-report')
            ->with('success', 'Freelancer payment deleted successfully.');
    }

    /**
     * Show all payments (with details) for one freelancer.
     */
    public function payments(string $id)
    {
        $freelancer = Freelancer::findOrFail($id);

        $journals = $this->freelancerPaymentQuery($freelancer->id)->get();

        return Inertia::render('freelancer/FreelancerPaymentHistory', [
            'freelancer' => $freelancer,
            'journals' => $journals,
        ]);
    }

    /**
     * Download all payments (with details) for one freelancer as PDF.
     */
    public function paymentsPdf(string $id)
    {
        $freelancer = Freelancer::findOrFail($id);

        $journals = $this->freelancerPaymentQuery($freelancer->id)->get();

        $totalDebit = $journals->sum(fn ($j) => $j->details->sum('debit'));
        $totalCredit = $journals->sum(fn ($j) => $j->details->sum('credit'));

        $pdf = Pdf::loadView('pdf.freelancer-payment-history', [
            'freelancer' => $freelancer,
            'journals' => $journals,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'generatedAt' => now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait');

        $filename = 'freelancer-payments-' . preg_replace('/[^A-Za-z0-9]+/', '-', $freelancer->name) . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    private function freelancerPaymentQuery(int $freelancerId)
    {
        return JournalEntry::query()
            ->where('freelancer_id', $freelancerId)
            ->with(['details.account'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }

    private function isFreelancerPayment(JournalEntry $journal): bool
    {
        return $journal->freelancer_id !== null || str_starts_with((string) $journal->voucher_no, 'FP-');
    }

    private function paymentReportQuery(Request $request)
    {
        $fromDate = $request->filled('from_date') ? $this->parseDate($request->from_date) : null;
        $toDate = $request->filled('to_date') ? $this->parseDate($request->to_date) : null;

        return JournalEntry::query()
            ->where(function ($q) {
                $q->whereNotNull('freelancer_id')
                    ->orWhere('voucher_no', 'like', 'FP-%');
            })
            ->with(['freelancer', 'details.account'])
            ->withSum('details as total_debit', 'debit')
            ->withSum('details as total_credit', 'credit')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(function ($q2) use ($search) {
                    $q2->where('voucher_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('freelancer', fn ($f) => $f->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('freelancer_id'), fn ($q) => $q->where('freelancer_id', $request->input('freelancer_id')))
            ->when($fromDate, fn ($q) => $q->whereDate('transaction_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('transaction_date', '<=', $toDate))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }

    private function reverseJournalBalances(JournalEntry $journal): void
    {
        foreach ($journal->details as $detail) {
            $account = ChartOfAccount::find($detail->account_id);
            if (!$account) continue;

            $debit = (float) ($detail->debit ?? 0);
            $credit = (float) ($detail->credit ?? 0);
            $isDebitNormal = in_array($account->account_type, ['Asset', 'Expense']);
            $balanceChange = $isDebitNormal ? ($debit - $credit) : ($credit - $debit);

            $account->decrement('current_balance', $balanceChange);
        }
    }

    private function applyJournalLines(JournalEntry $journal, array $lines): void
    {
        foreach ($lines as $line) {
            $account = ChartOfAccount::findOrFail($line['account_id']);

            JournalEntryDetail::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $account->id,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'remarks' => $line['remarks'] ?? null,
            ]);

            $isDebitNormal = in_array($account->account_type, ['Asset', 'Expense']);
            $balanceChange = $isDebitNormal
                ? ($line['debit'] - $line['credit'])
                : ($line['credit'] - $line['debit']);

            $account->increment('current_balance', $balanceChange);
        }
    }

    private function parseDate(?string $dateString): ?string
    {
        if (!$dateString) return null;

        $dateString = trim($dateString);

        foreach (['d-m-Y', 'Y-m-d', 'm/d/Y', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $dateString)->format('Y-m-d');
            } catch (\Exception $e) {
                continue;
            }
        }

        try {
            return Carbon::parse($dateString)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Store a new freelancer.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'status' => 'required|boolean',
            'project_name' => 'nullable|string|max:255',
            'project_type' => 'required|in:mobile,web,others',
        ]);

        $freelancer = Freelancer::create($validated);

        if ($request->input('redirect_to') === 'payment') {
            return redirect()->route('freelancer.payment')
                ->with('success', 'Freelancer created successfully!')
                ->with('created_freelancer_id', $freelancer->id);
        }

        return redirect()->route('freelancer.index')
            ->with('success', 'Freelancer created successfully!');
    }

    /**
     * Update a freelancer.
     */
    public function update(Request $request, string $id)
    {
        $freelancer = Freelancer::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'status' => 'required|boolean',
            'project_name' => 'nullable|string|max:255',
            'project_type' => 'required|in:mobile,web,others',
        ]);

        $freelancer->update($validated);

        return redirect()->back()->with('success', 'Freelancer updated successfully.');
    }

    public function toggleStatus($id)
    {
        $freelancer = Freelancer::findOrFail($id);

        $freelancer->status = $freelancer->status == 1 ? 0 : 1;
        $freelancer->save();

        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Delete a freelancer.
     */
    public function destroy(string $id)
    {
        $freelancer = Freelancer::findOrFail($id);
        $freelancer->delete();

        return to_route('freelancer.index');
    }
}
