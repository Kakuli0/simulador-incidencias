<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * @author Alonso Coronado Alcalde
     * Crea la tabla de objetivos del dashboard
     */
    public function up(): void {
        Schema::create('objetivos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); //Nombre descriptivo del objetivo
            $table->unsignedInteger('objetivo'); //Valor objetivo a alcanzar
            $table->unsignedInteger('valor')->default(0); //Valor actual (actualizado manualmente)
            $table->unsignedTinyInteger('mes'); //Mes del objetivo (1-12)
            $table->unsignedSmallInteger('anio'); //Año del objetivo
            $table->timestamps();
        });
    }

    /**
     * Elimina la tabla de objetivos
     */
    public function down(): void {
        Schema::dropIfExists('objetivos');
    }
};
