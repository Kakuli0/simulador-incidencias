<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Modo extends Model {
    //Campos que se pueden insertar en la tabla modo
    protected $fillable = ['nombre', 'descripcion', 'dificultad', 'prompt', 'tipo'];

    //Un modo tiene muchas conversaciones
    public function conversaciones() {
        return $this->hasMany(Conversacione::class);
    }
}
