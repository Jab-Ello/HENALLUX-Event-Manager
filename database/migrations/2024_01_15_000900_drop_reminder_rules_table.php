<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Les rappels par evenement (reminder_rules) sont remplaces par des gabarits
 * globaux reutilisables (reminder_templates + reminder_sends, voir les deux
 * migrations precedentes). L'ancienne table n'est plus utilisee nulle part
 * dans le code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reminder_rules');
    }

    public function down(): void
    {
        // Volontairement non reversible : la structure precise de
        // l'ancienne table n'a plus d'utilite une fois abandonnee.
    }
};
