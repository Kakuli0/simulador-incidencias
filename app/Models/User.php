<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable {
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     * Los atributos que son asignables masivamente
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'google2fa_secret',
        'two_factor_setup_completed',
    ];

    /**
     * @var list<string>
     * Los atributos que deben ser ocultados para la serializacion
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     * Los atributos que deben ser casteados
     */
    protected function casts(): array {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', //Encripta la contraseña
            'google2fa_secret' => 'encrypted' //Encripta el secreto de la autenticación de dos factores
        ];
    }

    //Un usuario tiene muchas conversaciones
    public function conversaciones() {
        return $this->hasMany(Conversacione::class, 'usuario_id');
    }
    /**
     * @author Alonso Coronado Alcalde
     * @return string
     * Devuelve la ruta de inicio segun el rol del usuario
     */
    public function getHomeRoute(): string {
        //Devuelve la ruta de inicio segun el rol del usuario
        //En caso de añadir mas roles solo hay que añadir un nuevo caso en el match
        return match ($this->rol) {
            'jefe_tecnico' => 'gestion.inicio',
            'tecnico' => 'tecnico.inicio',
            'admin' => 'gestion.inicio',
            default => 'dashboard', //Por defecto devuelve la ruta dashboard
        };
    }
}