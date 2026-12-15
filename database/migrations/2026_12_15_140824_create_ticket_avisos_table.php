<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ticket_avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mensaje_predeterminado_id')->nullable()->constrained('mensajes_predeterminados')->nullOnDelete();
            $table->string('mensaje', 300);
            $table->string('nivel', 20)->default('Warning');
            $table->foreignId('publicado_por')->constrained('users')->restrictOnDelete();
            $table->dateTime('expira_at');
            $table->dateTime('desactivado_at')->nullable();
            $table->foreignId('desactivado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['desactivado_at', 'expira_at'], 'ticket_avisos_vigentes_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_avisos');
    }
};
