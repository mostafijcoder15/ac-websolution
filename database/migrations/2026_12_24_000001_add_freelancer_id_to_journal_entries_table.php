<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('freelancer_id')->nullable()->after('transaction_type');
            $table->index('freelancer_id');
        });

        // Backfill freelancer_id for old freelancer payment entries.
        $freelancers = DB::table('freelancers')->pluck('id', 'name');

        $journals = DB::table('journal_entries')
            ->where('voucher_no', 'like', 'FP-%')
            ->whereNull('freelancer_id')
            ->get(['id', 'description']);

        foreach ($journals as $journal) {
            if (!$journal->description) {
                continue;
            }

            $name = trim(str_replace('Freelancer Payment -', '', $journal->description));

            if (isset($freelancers[$name])) {
                DB::table('journal_entries')
                    ->where('id', $journal->id)
                    ->update(['freelancer_id' => $freelancers[$name]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex(['freelancer_id']);
            $table->dropColumn('freelancer_id');
        });
    }
};
