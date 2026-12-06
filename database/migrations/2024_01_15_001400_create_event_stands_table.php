<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_stands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();

            $table->string('name');
            $table->text('description')->nullable();

            $table->unsignedInteger('min_profs')->nullable();
            $table->unsignedInteger('max_profs')->nullable();

            // Info-horaire du stand (peut differer des tranches horaires de
            // l'evenement, ex: stand ouvert seulement une partie de la journee).
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('closes_at')->nullable();

            // Si vrai, tous les professeurs du domaine de l'evenement peuvent
            // s'inscrire, sans tenir compte des tags domaine/section ci-dessous.
            $table->boolean('open_to_all')->default(false);

            $table->timestamps();
        });

        // Tags d'eligibilite : un stand peut cibler un ou plusieurs domaines
        // et/ou sections (eligible si l'un OU l'autre correspond au professeur).
        Schema::create('event_stand_domain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_stand_id')->constrained('event_stands')->cascadeOnDelete();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->unique(['event_stand_id', 'domain_id']);
        });

        Schema::create('event_stand_section', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_stand_id')->constrained('event_stands')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->unique(['event_stand_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_stand_section');
        Schema::dropIfExists('event_stand_domain');
        Schema::dropIfExists('event_stands');
    }
};
