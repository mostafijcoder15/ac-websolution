<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoices')) {
            return;
        }

        // Invoice approve workflow: draft → approved.
        // Keep legacy values (sent / overdue) for existing data.
        DB::statement(
            "ALTER TABLE invoices
                MODIFY `status`
                ENUM('draft','sent','approved','partial','paid','overdue','cancelled')
                NOT NULL DEFAULT 'draft'"
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('invoices')) {
            return;
        }

        // Map back the new value so the narrower ENUM stays valid.
        DB::statement("UPDATE invoices SET `status` = 'draft' WHERE `status` = 'approved'");

        DB::statement(
            "ALTER TABLE invoices
                MODIFY `status`
                ENUM('draft','sent','partial','paid','overdue','cancelled')
                NOT NULL DEFAULT 'draft'"
        );
    }
};
