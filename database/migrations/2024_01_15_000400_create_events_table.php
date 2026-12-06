<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            $table->text('description')->nullable();
            $table->text('practical_info')->nullable();

            // Departement cible par l'evenement : seuls les professeurs de ce
            // domaine peuvent le voir et s'y inscrire.
            $table->foreignId('domain_id')->constrained('domains')->restrictOnDelete();

            $table->dateTime('event_date');
            $table->decimal('duration_hours', 5, 2);

            // Inscriptions ouvertes/fermees (bascule manuelle par l'admin).
            $table->boolean('registration_open')->default(true);
            // Date limite d'inscription, visible des professeurs.
            $table->dateTime('registration_deadline')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['domain_id', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
