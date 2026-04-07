<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asignacion extends Model
{
    protected $table = 'asignaciones';

    protected $fillable = [
        'user_id',
        'modo_id',
        'estado',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function modo()
    {
        return $this->belongsTo(Modo::class);
    }
}
