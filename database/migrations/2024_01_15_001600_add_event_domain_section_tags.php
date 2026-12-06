<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un evenement pouvait jusqu'ici ne cibler qu'un seul domaine (domain_id,
 * obligatoire). On passe a un systeme de tags, a l'image des stands
 * (event_stand_domain/event_stand_section) : un evenement peut desormais
 * cibler plusieurs domaines, plusieurs sections, ou aucun des deux - auquel
 * cas il est ouvert a tous les professeurs (voir Event::isEligible()).
 *
 * La colonne domain_id est conservee (rendue facultative) pour ne rien casser
 * en base, mais n'est plus utilisee par l'application : on lui substitue les
 * nouvelles tables pivot ci-dessous, initialisees a partir des donnees
 * existantes pour ne changer la visibilite d'aucun evenement deja cree.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('domain_id')->nullable()->change();
        });

        Schema::create('event_domain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->unique(['event_id', 'domain_id']);
        });

        Schema::create('event_section', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->unique(['event_id', 'section_id']);
        });

        DB::table('events')
            ->whereNotNull('domain_id')
            ->orderBy('id')
            ->select('id', 'domain_id')
            ->get()
            ->each(function ($event) {
                DB::table('event_domain')->insertOrIgnore([
                    'event_id' => $event->id,
                    'domain_id' => $event->domain_id,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_section');
        Schema::dropIfExists('event_domain');

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('domain_id')->nullable(false)->change();
        });
    }
};
