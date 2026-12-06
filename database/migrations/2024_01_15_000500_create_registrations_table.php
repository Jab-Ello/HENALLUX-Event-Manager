<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();

            // Copie de la duree de l'evenement au moment de l'inscription, pour ne
            // pas modifier retroactivement le decompte d'un professeur si la duree
            // de l'evenement est corrigee plus tard.
            $table->decimal('hours_counted', 5, 2);

            // 'active' ou 'cancelled' (voir App\Enums\RegistrationStatus).
            $table->string('status')->default('active');
            // 'self' ou 'admin' (voir App\Enums\RegistrationSource).
            $table->string('registered_by');

            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
