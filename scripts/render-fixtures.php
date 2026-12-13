<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection();
$actual = $connection->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account');
if ($connection->getDriverName() !== 'mysql'
    || config('database.connections.mysql.host') !== 'database'
    || $actual->db !== 'portal_campanas_render_testing'
    || ! str_starts_with($actual->account, 'render_test_app@')) {
    throw new RuntimeException('Fixtures bloqueados: solo se permite la base exclusiva del ensayo Render.');
}

$password = getenv('SMOKE_PASSWORD');
if (! is_string($password) || strlen($password) < 32) {
    throw new RuntimeException('Falta la clave privada de los fixtures.');
}

$accounts = [
    ['Agencia Render', 'agency@render.example.test', User::AGENCY],
    ['Cliente Render Aurora', 'aurora@render.example.test', User::CLIENT],
    ['Cliente Render Nube', 'nube@render.example.test', User::CLIENT],
];
if (User::whereNotIn('email', array_column($accounts, 1))->exists()) {
    throw new RuntimeException('La base de pruebas contiene cuentas ajenas a este ensayo.');
}
DB::transaction(function () use ($accounts, $password) {
    foreach ($accounts as [$name, $email, $role]) {
        $user = User::firstOrCreate(['email' => $email], compact('name', 'role', 'password'));
        if ($user->role !== $role) {
            throw new RuntimeException('Un fixture existente tiene otro rol; revisar la base exclusiva.');
        }
    }
});
echo "Fixtures ficticios preparados en la base exclusiva.\n";
