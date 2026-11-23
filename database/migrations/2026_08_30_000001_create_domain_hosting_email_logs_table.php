<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_hosting_email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_hosting_management_id')
                ->constrained('domain_hosting_managements')
                ->cascadeOnDelete();
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->string('status', 20)->default('sent'); // sent | failed
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['domain_hosting_management_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_hosting_email_logs');
    }
};
