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
        Schema::create('mensajes_predeterminados', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 255);
            $table->string('mensaje', 300);
            $table->string('nivel', 20)->default('Warning');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mensajes_predeterminados');
    }
};
