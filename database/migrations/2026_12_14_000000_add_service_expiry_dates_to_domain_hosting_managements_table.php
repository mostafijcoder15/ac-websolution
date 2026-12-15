<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A client often buys the domain first and the hosting months later, so one
     * record now carries a separate registration/expiry pair for each service.
     * The old single pair is backfilled into the matching service, then removed.
     */
    public function up(): void
    {
        Schema::table('domain_hosting_managements', function (Blueprint $table) {
            $table->date('domain_registration_date')->nullable()->after('service_type_remarks');
            $table->date('domain_expire_date')->nullable()->after('domain_registration_date');
            $table->date('hosting_registration_date')->nullable()->after('domain_expire_date');
            $table->date('hosting_expire_date')->nullable()->after('hosting_registration_date');
        });

        DB::table('domain_hosting_managements')
            ->where('service_type', 'hosting')
            ->update([
                'hosting_registration_date' => DB::raw('registration_date'),
                'hosting_expire_date' => DB::raw('expire_date'),
            ]);

        DB::table('domain_hosting_managements')
            ->where(function ($query) {
                $query->whereNull('service_type')->orWhere('service_type', '!=', 'hosting');
            })
            ->update([
                'domain_registration_date' => DB::raw('registration_date'),
                'domain_expire_date' => DB::raw('expire_date'),
            ]);

        Schema::table('domain_hosting_managements', function (Blueprint $table) {
            $table->dropColumn(['registration_date', 'expire_date']);
        });
    }

    public function down(): void
    {
        Schema::table('domain_hosting_managements', function (Blueprint $table) {
            $table->date('registration_date')->nullable()->after('service_type_remarks');
            $table->date('expire_date')->nullable()->after('registration_date');
        });

        DB::table('domain_hosting_managements')
            ->where('service_type', 'hosting')
            ->update([
                'registration_date' => DB::raw('hosting_registration_date'),
                'expire_date' => DB::raw('hosting_expire_date'),
            ]);

        DB::table('domain_hosting_managements')
            ->where(function ($query) {
                $query->whereNull('service_type')->orWhere('service_type', '!=', 'hosting');
            })
            ->update([
                'registration_date' => DB::raw('domain_registration_date'),
                'expire_date' => DB::raw('domain_expire_date'),
            ]);

        Schema::table('domain_hosting_managements', function (Blueprint $table) {
            $table->dropColumn([
                'domain_registration_date',
                'domain_expire_date',
                'hosting_registration_date',
                'hosting_expire_date',
            ]);
        });
    }
};
