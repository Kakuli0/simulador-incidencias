<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asignacion extends Model {
    protected $table = 'asignaciones'; //Nombre de la tabla

    protected $fillable = [
        'user_id', //ID del usuario
        'modo_id', //ID del modo
        'estado', //Estado de la asignacion
    ];

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     * Devuelve el usuario al que pertenece la asignacion
     */
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     * Devuelve el modo de simulacro al que pertenece la asignacion
     */
    public function modo() {
        return $this->belongsTo(Modo::class);
    }
}