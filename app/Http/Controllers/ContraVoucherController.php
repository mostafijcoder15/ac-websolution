<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\ContraVoucher;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ContraVoucherController extends Controller
{
    public function index(Request $request)
    {
        $fromDate = $request->filled('from_date') ? $this->parseDate($request->from_date) : null;
        $toDate   = $request->filled('to_date')   ? $this->parseDate($request->to_date)   : null;

        if ($fromDate && $toDate && $fromDate > $toDate) {
            return back()->with('error', 'From date cannot be greater than to date');
        }

        $vouchers = ContraVoucher::query()
            ->with([
                'fromAccount:id,account_code,account_name',
                'toAccount:id,account_code,account_name',
            ])
            ->when($request->filled('voucher_no'), fn ($q) =>
                $q->where('voucher_no', 'like', '%' . $request->voucher_no . '%')
            )
            ->when($request->filled('from_account_id') && is_numeric($request->from_account_id), fn ($q) =>
                $q->where('from_account_id', $request->from_account_id)
            )
            ->when($request->filled('to_account_id') && is_numeric($request->to_account_id), fn ($q) =>
                $q->where('to_account_id', $request->to_account_id)
            )
            ->when($fromDate && $toDate, fn ($q) =>
                $q->whereBetween('voucher_date', [$fromDate, $toDate])
            )
            ->when($fromDate && !$toDate, fn ($q) =>
                $q->whereDate('voucher_date', '>=', $fromDate)
            )
            ->when(!$fromDate && $toDate, fn ($q) =>
                $q->whereDate('voucher_date', '<=', $toDate)
            )
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return Inertia::render('Contra/Index', [
            'vouchers' => $vouchers,
            'accounts' => $this->getCashBankAccounts(),
            'filters'  => $request->only(['voucher_no', 'from_account_id', 'to_account_id', 'from_date', 'to_date']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Contra/Create', [
            'accounts'   => $this->getCashBankAccounts(),
            'voucher_no' => $this->generateContraNo(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'voucher_no'      => 'required|string|max:50|unique:contra_vouchers,voucher_no',
            'voucher_date'    => 'required|date_format:d-m-Y',
            'from_account_id' => 'required|exists:chart_of_accounts,id|different:to_account_id',
            'to_account_id'   => 'required|exists:chart_of_accounts,id|different:from_account_id',
            'amount'          => 'required|numeric|min:0.01',
            'description'     => 'nullable|string',
        ]);

        $voucherDate = Carbon::createFromFormat('d-m-Y', $validated['voucher_date'])->format('Y-m-d');

        DB::beginTransaction();

        try {
            $voucher = ContraVoucher::create([
                'voucher_no'       => $validated['voucher_no'],
                'voucher_date'     => $voucherDate,
                'from_account_id'  => $validated['from_account_id'],
                'to_account_id'    => $validated['to_account_id'],
                'amount'           => $validated['amount'],
                'description'      => $validated['description'] ?? null,
            ]);

            $this->applyContraBalances(
                (int) $validated['from_account_id'],
                (int) $validated['to_account_id'],
                (float) $validated['amount']
            );

            DB::commit();

            return redirect()
                ->route('contra')
                ->with('success', 'Contra voucher created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(string $id)
    {
        $voucher = ContraVoucher::with([
            'fromAccount',
            'toAccount',
        ])->findOrFail($id);

        return Inertia::render('Contra/DetailsView', [
            'voucher' => $voucher,
        ]);
    }

    public function edit(string $id)
    {
        $voucher = ContraVoucher::findOrFail($id);

        if ($voucher->voucher_date) {
            $voucher->voucher_date = Carbon::parse($voucher->voucher_date)->format('d-m-Y');
        }

        return Inertia::render('Contra/Edit', [
            'voucher'  => $voucher,
            'accounts' => $this->getCashBankAccounts(),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $voucher = ContraVoucher::findOrFail($id);

        $validated = $request->validate([
            'voucher_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('contra_vouchers', 'voucher_no')->ignore($voucher->id),
            ],
            'voucher_date'    => 'required|date_format:d-m-Y',
            'from_account_id' => 'required|exists:chart_of_accounts,id|different:to_account_id',
            'to_account_id'   => 'required|exists:chart_of_accounts,id|different:from_account_id',
            'amount'          => 'required|numeric|min:0.01',
            'description'     => 'nullable|string',
        ]);

        $voucherDate = Carbon::createFromFormat('d-m-Y', $validated['voucher_date'])->format('Y-m-d');

        DB::beginTransaction();

        try {
            $this->revertContraBalances(
                (int) $voucher->from_account_id,
                (int) $voucher->to_account_id,
                (float) $voucher->amount
            );

            $voucher->update([
                'voucher_no'       => $validated['voucher_no'],
                'voucher_date'     => $voucherDate,
                'from_account_id'  => $validated['from_account_id'],
                'to_account_id'    => $validated['to_account_id'],
                'amount'           => $validated['amount'],
                'description'      => $validated['description'] ?? null,
            ]);

            $this->applyContraBalances(
                (int) $validated['from_account_id'],
                (int) $validated['to_account_id'],
                (float) $validated['amount']
            );

            DB::commit();

            return redirect()
                ->route('contra')
                ->with('success', 'Contra voucher updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();

        try {
            $voucher = ContraVoucher::findOrFail($id);

            $this->revertContraBalances(
                (int) $voucher->from_account_id,
                (int) $voucher->to_account_id,
                (float) $voucher->amount
            );

            $voucher->delete();

            DB::commit();

            return redirect()
                ->route('contra')
                ->with('success', 'Contra voucher deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function downloadPdf(Request $request)
    {
        $fromDate = null;
        $toDate = null;

        if ($request->filled('from_date')) {
            try {
                $fromDate = $this->parseDate($request->from_date);
            } catch (\Throwable $e) {
                $fromDate = null;
            }
        }

        if ($request->filled('to_date')) {
            try {
                $toDate = $this->parseDate($request->to_date);
            } catch (\Throwable $e) {
                $toDate = null;
            }
        }

        $vouchers = ContraVoucher::query()
            ->with([
                'fromAccount:id,account_code,account_name',
                'toAccount:id,account_code,account_name',
            ])
            ->when($request->filled('voucher_no'), fn ($q) =>
                $q->where('voucher_no', 'like', '%' . $request->voucher_no . '%')
            )
            ->when($request->filled('from_account_id') && is_numeric($request->from_account_id), fn ($q) =>
                $q->where('from_account_id', $request->from_account_id)
            )
            ->when($request->filled('to_account_id') && is_numeric($request->to_account_id), fn ($q) =>
                $q->where('to_account_id', $request->to_account_id)
            )
            ->when($fromDate, fn ($q) => $q->whereDate('voucher_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('voucher_date', '<=', $toDate))
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->get();

        $totalAmount = $vouchers->sum('amount');

        $pdf = Pdf::loadView('pdf.contra-list', [
            'vouchers'    => $vouchers,
            'totalAmount' => $totalAmount,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle'    => $this->buildFilterSubtitle($request->only(['voucher_no', 'from_account_id', 'to_account_id', 'from_date', 'to_date'])),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('contra-vouchers-' . now()->format('Ymd-His') . '.pdf');
    }

    public function downloadDetailsPdf(string $id)
    {
        $voucher = ContraVoucher::with([
            'fromAccount',
            'toAccount',
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.contra-details', [
            'voucher'     => $voucher,
            'generatedAt' => now()->format('d M Y, h:i A'),
            'subtitle'    => $voucher->voucher_no . ' | ' . Carbon::parse($voucher->voucher_date)->format('d M Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('contra-' . $voucher->voucher_no . '-' . now()->format('Ymd-His') . '.pdf');
    }

    private function getCashBankAccounts()
    {
        return ChartOfAccount::where('is_active', 1)
            ->where('account_type', 'Asset')
            ->where(function ($q) {
                $q->where('account_code', '1100')
                  ->orWhere('account_code', 'like', '111%')
                  ->orWhere('account_code', 'like', '112%')
                  ->orWhere('account_code', 'like', '113%')
                  ->orWhere('account_code', 'like', '114%');
            })
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_name', 'account_type', 'parent_id']);
    }

    private function generateContraNo(): string
    {
        $lastVoucher = ContraVoucher::where('voucher_no', 'like', 'CV-%')
            ->orderByRaw('CAST(SUBSTRING(voucher_no, -4) AS UNSIGNED) DESC')
            ->orderByDesc('id')
            ->value('voucher_no');

        $lastNumber = $lastVoucher ? ((int) substr($lastVoucher, -4)) : 0;

        return 'CV-' . date('Y') . '-' . str_pad(($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    private function applyContraBalances(int $fromAccountId, int $toAccountId, float $amount): void
    {
        $fromAccount = ChartOfAccount::find($fromAccountId);
        if ($fromAccount) {
            $change = $this->balanceChange($fromAccount->account_type, 0, $amount);
            $fromAccount->increment('current_balance', $change);
        }

        $toAccount = ChartOfAccount::find($toAccountId);
        if ($toAccount) {
            $change = $this->balanceChange($toAccount->account_type, $amount, 0);
            $toAccount->increment('current_balance', $change);
        }
    }

    private function revertContraBalances(int $fromAccountId, int $toAccountId, float $amount): void
    {
        $fromAccount = ChartOfAccount::find($fromAccountId);
        if ($fromAccount) {
            $change = $this->balanceChange($fromAccount->account_type, 0, $amount);
            $fromAccount->decrement('current_balance', $change);
        }

        $toAccount = ChartOfAccount::find($toAccountId);
        if ($toAccount) {
            $change = $this->balanceChange($toAccount->account_type, $amount, 0);
            $toAccount->decrement('current_balance', $change);
        }
    }

    private function balanceChange(string $accountType, float $debit, float $credit): float
    {
        return match ($accountType) {
            'Asset', 'Expense'           => $debit - $credit,
            'Liability', 'Equity', 'Income' => $credit - $debit,
            default => 0,
        };
    }

    private function parseDate(string $dateString): string
    {
        $dateString = trim($dateString);
        $formats = ['d-m-Y', 'Y-m-d', 'm/d/Y', 'd/m/Y'];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $dateString)->format('Y-m-d');
            } catch (\Exception $e) {
                continue;
            }
        }

        return Carbon::parse($dateString)->format('Y-m-d');
    }

    private function buildFilterSubtitle(array $filters): string
    {
        $parts = [];
        if (!empty($filters['voucher_no']))       $parts[] = 'Voucher: ' . $filters['voucher_no'];
        if (!empty($filters['from_date']))        $parts[] = 'From: ' . $filters['from_date'];
        if (!empty($filters['to_date']))          $parts[] = 'To: ' . $filters['to_date'];
        if (!empty($filters['from_account_id']))  $parts[] = 'From Account ID: ' . $filters['from_account_id'];
        if (!empty($filters['to_account_id']))    $parts[] = 'To Account ID: ' . $filters['to_account_id'];

        return $parts ? implode(' | ', $parts) : 'All Records';
    }
}
