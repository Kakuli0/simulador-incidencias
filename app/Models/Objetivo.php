<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Objetivo extends Model {
    /**
     * @author Alonso Coronado Alcalde
     * Modelo para los objetivos del dashboard
     */
    protected $table = 'objetivos';

    protected $fillable = [
        'nombre',
        'objetivo',
        'valor',
        'mes',
        'anio',
    ];

    protected $casts = [
        'objetivo' => 'integer',
        'valor'    => 'integer',
        'mes'      => 'integer',
        'anio'     => 'integer',
    ];

    /**
     * @return int
     * Calcula el porcentaje de progreso (máximo 100%)
     */
    public function getPorcentajeAttribute(): int {
        if ($this->objetivo <= 0) return 100;
        return min(100, (int) round(($this->valor / $this->objetivo) * 100));
    }
}
