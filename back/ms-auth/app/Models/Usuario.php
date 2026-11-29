<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    protected $table = 'usuarios';

    // La contraseña nunca se devuelve en el JSON
    protected $hidden = ['contrasena'];

    protected $casts = [
        'sesion_activa' => 'boolean',
    ];
}