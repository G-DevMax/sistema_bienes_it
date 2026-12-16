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
        Schema::create('funcionarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('cedula', 15)->nullable()->unique();
            // Columna para la clave foránea de la dependencia (FK)
            $table->foreignId('dependencia_id')->constrained('dependencias')->onUpdate('cascade')->onDelete('restrict');
            $table->tinyInteger('estado_funcionario')->default(1); // 1 para activo, 0 para inactivo
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('funcionarios');
    }
};
