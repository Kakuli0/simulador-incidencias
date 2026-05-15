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
        Schema::create('modos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); //Nombre del modo
            $table->string('descripcion'); //Descripcion del modo
            $table->enum('dificultad', ['facil', 'medio', 'dificil']); //Dificultad del modo (Se puede llegar a borrar)
            $table->enum('tipo', ['voz', 'texto']); //Tipo de modo
            $table->text('prompt'); //Prompt del modo, en caso que no se escriba nada se cogerá un prompt por defecto
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modos');
    }
};
