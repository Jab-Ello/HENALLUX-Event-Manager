<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * App\Enums\WorkloadInputType::Hours (saisie directe d'un nombre
     * d'heures requises) devient ::Events (saisie directe d'un nombre
     * d'évènements requis) -- même mécanisme, nouvelle unité (voir
     * App\Services\WorkloadService).
     */
    public function up(): void
    {
        DB::table('users')->where('workload_input_type', 'hours')->update(['workload_input_type' => 'events']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('workload_hours_override');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('workload_events_override')->nullable()->after('workload_tenths');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('workload_events_override');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('workload_hours_override', 6, 2)->nullable()->after('workload_tenths');
        });

        DB::table('users')->where('workload_input_type', 'events')->update(['workload_input_type' => 'hours']);
    }
};
