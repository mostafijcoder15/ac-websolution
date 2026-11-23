<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The loans table previously existed only in deployed databases
     * (created outside of migrations), which let its schema drift from
     * the code: production had loan_sub_type NOT NULL while the app
     * (and local DB) treat it as nullable / institutional-only.
     * Record the intended schema here so fresh installs get it right.
     * Guarded so running this on a DB that already has loans is a no-op;
     * the follow-up migration aligns the existing column.
     */
    public function up(): void
    {
        if (Schema::hasTable('loans')) {
            return;
        }

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->enum('loan_category', ['institutional', 'personal', 'interest_free', 'working_capital'])
                ->nullable()->default('personal');
            // Only meaningful for institutional loans (bank / nbfi).
            // Personal, interest_free and working_capital loans have no sub-type.
            $table->enum('loan_sub_type', ['bank', 'nbfi'])->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('nbfi_id')->nullable();
            $table->unsignedBigInteger('investor_id')->nullable();
            $table->decimal('loan_amount', 15, 2)->nullable();
            $table->decimal('interest_rate', 5, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->tinyInteger('status')->nullable()->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
