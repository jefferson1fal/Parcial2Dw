<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable; // Para login con Auth
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable; // HasApiTokens habilita Sanctum

    protected $table = 'usuarios'; // Tabla en BD del tenant

    protected $fillable = [
        'nombre', // Nombre visible
        'email',  // Único por tenant
        'rol',    // admin | usuario
        'password'
    ];

    // Ocultar el password al devolver el modelo en JSON
    protected $hidden = [
        'password', // Nunca exponer hash
    ];
}
