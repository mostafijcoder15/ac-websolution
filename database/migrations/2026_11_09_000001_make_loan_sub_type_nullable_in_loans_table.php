<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fix: SQLSTATE[23000] 1048 Column 'loan_sub_type' cannot be null
     *
     * LoanController intentionally stores loan_sub_type = NULL for
     * personal / interest_free / working_capital loans (only
     * institutional loans have a bank/nbfi sub-type), and the UI only
     * renders the sub-type field for institutional loans.
     * Production's loans table had loan_sub_type NOT NULL, so creating
     * e.g. a personal loan (investor_id=1, amount=100000) failed on insert.
     * Make the column (and the other category-dependent columns) nullable,
     * matching the local schema where personal loans already store NULL.
     */
    public function up(): void
    {
        if (! Schema::hasTable('loans')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->enum('loan_sub_type', ['bank', 'nbfi'])->nullable()->change();
            $table->unsignedBigInteger('bank_id')->nullable()->change();
            $table->unsignedBigInteger('nbfi_id')->nullable()->change();
            $table->unsignedBigInteger('investor_id')->nullable()->change();
            $table->decimal('interest_rate', 5, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Intentionally not restoring NOT NULL: personal, interest_free and
        // working_capital loans legitimately store NULL loan_sub_type, so
        // reverting would break those rows / reintroduce the 1048 error.
        if (! Schema::hasTable('loans')) {
            return;
        }
    }
};
