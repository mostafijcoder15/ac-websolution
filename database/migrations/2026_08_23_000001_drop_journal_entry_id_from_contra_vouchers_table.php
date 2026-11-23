<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('contra_vouchers', 'journal_entry_id')) {
            Schema::table('contra_vouchers', function (Blueprint $table) {
                $table->dropForeign(['journal_entry_id']);
                $table->dropColumn('journal_entry_id');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('contra_vouchers', 'journal_entry_id')) {
            Schema::table('contra_vouchers', function (Blueprint $table) {
                $table->unsignedBigInteger('journal_entry_id')->nullable()->after('description');
                $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();
            });
        }
    }
};
