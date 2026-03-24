<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversacione extends Model {
    //Campos que se pueden insertar en la tabla conversacion
    protected $fillable = ['user_id', 'modo_id', 'estado', 'resultado', 'puntuacion'];

    //Una conversación pertenece a un usuario
    public function user() {
        return $this->belongsTo(User::class);
    }

    //Una conversación pertenece a un modo
    public function modo() {
        return $this->belongsTo(Modo::class);
    }
}
