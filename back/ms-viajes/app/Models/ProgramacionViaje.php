<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramacionViaje extends Model
{
    protected $connection = 'rutas';
    protected $table = 'programaciones_viajes';
}