<?php
use Illuminate\Database\Capsule\Manager as Capsule;

$capsule = new Capsule;

// Conexión propia del microservicio (la que usan los modelos por defecto)
$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => '127.0.0.1',
    'database'  => 'ms_conductores_db',
    'username'  => 'root',
    'password'  => '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
]);

// Conexión solo para validar el token (lee la tabla usuarios de ms-auth)
$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => '127.0.0.1',
    'database'  => 'ms_auth_db',
    'username'  => 'root',
    'password'  => '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
], 'auth');

$capsule->setAsGlobal();
$capsule->bootEloquent();