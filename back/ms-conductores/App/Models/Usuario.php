<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Solo se usa para validar el token: lee la tabla usuarios de la base de ms-auth
class Usuario extends Model
{
    protected $connection = 'auth';
    protected $table = 'usuarios';
    public $timestamps = false;
    protected $hidden = ['contrasena'];
}