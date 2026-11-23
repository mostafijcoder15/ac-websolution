<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE journal_entries MODIFY transaction_type ENUM('sale','purchase','payment','receipt','approved','contra') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE journal_entries MODIFY transaction_type ENUM('sale','purchase','payment','receipt','approved') NOT NULL");
    }
};
