<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Modo extends Model {
    protected $fillable = [
        'nombre',
        'descripcion',
        'dificultad',
        'prompt'
    ];

    //Un modo puede tener muchas conversaciones
    public function conversaciones() {
        return $this->hasMany(Conversacion::class);
    }
}
