<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversacion extends Model {
    protected $fillable = [
        'user_id',
        'modo_id',
        'transcripcion',
        'nota',
        'observacion',
    ];

    //Un usuario puede tener muchas conversaciones
    public function user() {
        return $this->belongsTo(User::class);
    }

    //Un modo puede tener muchas conversaciones
    public function modo() {
        return $this->belongsTo(Modo::class);
    }
}
