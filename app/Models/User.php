<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'google2fa_secret',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    //Un usuario tiene muchas conversaciones
    public function conversaciones() {
        return $this->hasMany(Conversacione::class);
    }
    /**
     * @author Alonso Coronado Alcalde
     * @return string
     * Devuelve la ruta de inicio segun el rol del usuario
     */
    public function getHomeRoute(): string {
        /*
        Devuelve la ruta de inicio segun el rol del usuario, en caso de añadir mas 
        roles solo hay que añadir un nuevo caso en el match. Por defecto devuelve la ruta dashboard
        */
        return match ($this->rol) {
            'jefe_tecnico' => 'gestion.inicio',
            'tecnico' => 'tecnico.inicio',
            'admin' => 'gestion.inicio',
            default => 'dashboard',
        };
    }
}