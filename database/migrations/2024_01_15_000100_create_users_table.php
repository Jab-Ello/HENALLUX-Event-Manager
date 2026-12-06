<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // 'admin' ou 'professeur' (voir App\Enums\UserRole).
            $table->string('role')->default('professeur');

            // Departement du professeur (null pour un compte admin).
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();

            // Charge de travail annuelle : soit saisie en dixiemes (et le nombre
            // d'heures requises est derive du bareme), soit saisie directement en heures.
            // Voir App\Enums\WorkloadInputType et App\Services\WorkloadService.
            $table->string('workload_input_type')->nullable();
            $table->decimal('workload_tenths', 4, 1)->nullable();
            $table->decimal('workload_hours_override', 6, 2)->nullable();

            // Annee academique (ex: 2025 pour 2025-2026) servant de point de depart
            // au cycle de 2 ans pour les charges < 5/10eme ("1 jour tous les 2 ans").
            $table->unsignedSmallInteger('workload_cycle_reference_year')->nullable();

            // Derniere fois que le mail recapitulatif annuel lui a ete envoye.
            $table->timestamp('recap_last_sent_at')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
