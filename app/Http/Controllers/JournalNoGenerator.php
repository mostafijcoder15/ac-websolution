<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

/**
 * Helper to generate unique journal voucher numbers safely.
 *
 * Usage: JournalNoGenerator::generate()
 *        JournalNoGenerator::generate('INV')
 *        JournalNoGenerator::generate('PAY')
 */
class JournalNoGenerator
{
    /**
     * Get the next journal voucher number.
     *
     * Uses a MySQL named lock so only one process can generate a number
     * at any given moment — prevents duplicate key errors under load.
     *
     * @param string $prefix  Voucher prefix (e.g. 'JV', 'INV', 'PAY')
     * @throws \RuntimeException When the lock cannot be acquired within 5 seconds.
     */
    public static function generate(string $prefix = 'JV'): string
    {
        // Named lock: works with transactions (session-level, not table-locked)
        $locked = DB::selectOne("SELECT GET_LOCK('journal_no_gen_{$prefix}', 5) as l")->l ?? 0;

        if ($locked != 1) {
            throw new \RuntimeException('Could not acquire journal number lock. Please try again.');
        }

        try {
            // Look for last voucher_no starting with this prefix
            $lastVoucher = JournalEntry::where('voucher_no', 'like', "{$prefix}-%")
                ->orderByRaw("CAST(SUBSTRING(voucher_no, -4) AS UNSIGNED) DESC")
                ->orderByDesc('id')
                ->value('voucher_no');

            $lastNumber = $lastVoucher ? ((int) substr($lastVoucher, -4)) : 0;

            return $prefix . '-' . date('Y') . '-' . str_pad(($lastNumber + 1), 4, '0', STR_PAD_LEFT);
        } finally {
            DB::statement("SELECT RELEASE_LOCK('journal_no_gen_{$prefix}')");
        }
    }

    /**
     * Get the next voucher number in simple prefix-number format.
     *
     * Usage: JournalNoGenerator::generateSimple('FP-2026', 3) => FP-2026-001
     */
    public static function generateSimple(string $prefix, int $pad = 3): string
    {
        $locked = DB::selectOne("SELECT GET_LOCK('journal_no_gen_{$prefix}', 5) as l")->l ?? 0;

        if ($locked != 1) {
            throw new \RuntimeException('Could not acquire journal number lock. Please try again.');
        }

        try {
            $vouchers = JournalEntry::where('voucher_no', 'like', "{$prefix}-%")
                ->pluck('voucher_no');

            $lastNumber = 0;

            foreach ($vouchers as $voucher) {
                $parts = explode('-', $voucher);
                $number = (int) end($parts);
                if ($number > $lastNumber) {
                    $lastNumber = $number;
                }
            }

            return $prefix . '-' . str_pad(($lastNumber + 1), $pad, '0', STR_PAD_LEFT);
        } finally {
            DB::statement("SELECT RELEASE_LOCK('journal_no_gen_{$prefix}')");
        }
    }
}
