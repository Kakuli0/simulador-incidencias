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
        Schema::create('conversaciones', function (Blueprint $table) {
            $table->id(); //Id de la conversacion
            $table->foreignId('usuario_id')->constrained('users')->onDelete('cascade'); //Id del usuario que realiza la conversacion
            $table->foreignId('modo_id')->constrained('modos')->onDelete('cascade'); //Id del modo que se ha elegido
            $table->text('transcripcion'); //Conversacion entre la IA y el tecnico
            $table->integer('notas'); //Nota/Puntuacion de la conversacion
            $table->text('observacion'); //Observacion
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversaciones');
    }
};
