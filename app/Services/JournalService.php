<?php
namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalEntryDetail;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\DB;

class JournalService
{
    public function createEntry(
        string $transactionType,
        string $description,
        array $lines,
        ?string $voucherNo = null,
        ?string $transactionDate = null
    ): JournalEntry {
        return DB::transaction(function () use ($transactionType, $description, $lines, $voucherNo, $transactionDate) {

            // Balance check
            $totalDebit  = round(array_sum(array_column($lines, 'debit')), 2);
            $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);

            if ($totalDebit !== $totalCredit) {
                throw new \Exception("Journal not balanced. Dr: {$totalDebit} Cr: {$totalCredit}");
            }

            $journal = JournalEntry::create([
                'voucher_no'       => $voucherNo ?? $this->generateVoucherNo(),
                'transaction_date' => $transactionDate ?? now()->toDateString(),
                'transaction_type' => $transactionType,
                'description'      => $description,
            ]);

            foreach ($lines as $line) {
                if (($line['debit'] ?? 0) == 0 && ($line['credit'] ?? 0) == 0) continue;

                $account = ChartOfAccount::where('account_code', $line['account_code'])
                    ->firstOrFail();

                JournalEntryDetail::create([
                    'journal_entry_id' => $journal->id,
                    'account_id'       => $account->id,
                    'debit'            => $line['debit']  ?? 0,
                    'credit'           => $line['credit'] ?? 0,
                    'remarks'          => $line['remarks'] ?? null,
                ]);

                // COA current_balance update
                $this->updateBalance($account, $line['debit'] ?? 0, $line['credit'] ?? 0);
            }

            return $journal;
        });
    }

    private function updateBalance(ChartOfAccount $account, float $debit, float $credit): void
    {
        $isDebitNormal = in_array($account->account_type, ['Asset', 'Expense']);
        $account->current_balance += $isDebitNormal
            ? ($debit - $credit)
            : ($credit - $debit);
        $account->save();
    }

    private function generateVoucherNo(): string
    {
        $last = JournalEntry::latest('id')->value('id') ?? 0;
        return 'JV-' . date('Ym') . '-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }
}
