<?php

use App\Models\Campaign;
use App\Models\CampaignHistory;
use App\Models\User;
use Database\Seeders\EmbeddedDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$actual = DB::selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account');
if (getenv('DEMO_TEST') !== 'true' || ! config('demo.embedded')
    || config('database.connections.mysql.host') !== '127.0.0.1'
    || $actual->db !== 'portal_campanas_demo' || $actual->account !== 'portal_demo@127.0.0.1') {
    throw new RuntimeException('Ensayo bloqueado: no es la base interna del contenedor de pruebas.');
}
function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}
if (getenv('DEMO_CHECK') === 'fresh') {
    check(User::count() === 3 && Campaign::count() === 3 && CampaignHistory::count() === 5, 'El contenedor nuevo debe reconstruir la demo inicial.');
    check(User::whereNotNull('two_factor_confirmed_at')->count() === 0, 'El contenedor nuevo no debe heredar 2FA del anterior.');
} else {
    check(User::where('email', 'agencia@example.test')->firstOrFail()->hasEnabledTwoFactorAuthentication(), 'El flujo HTTP debe haber confirmado 2FA.');
}
$denied = false;
try {
    DB::select('SELECT User FROM mysql.user');
} catch (QueryException $exception) {
    $denied = true;
}
check($denied, 'El usuario de la aplicación no debe leer cuentas del servidor.');
function snapshot(): string
{
    // Solo se compara una huella en memoria; no se muestran hashes ni secretos cifrados de usuarios.
    return hash('sha256', json_encode([
        User::orderBy('id')->get()->map(fn ($user) => $user->getAttributes())->all(),
        DB::table('campaigns')->orderBy('id')->get()->all(),
        DB::table('campaign_histories')->orderBy('id')->get()->all(),
    ], JSON_THROW_ON_ERROR));
}
$before = snapshot();
config(['demo.agency_password' => bin2hex(random_bytes(32)), 'demo.aurora_password' => bin2hex(random_bytes(32)), 'demo.nube_password' => bin2hex(random_bytes(32))]);
app(EmbeddedDemoSeeder::class)->run();
check(hash_equals($before, snapshot()), 'Repetir la carga debe conservar contenido, historial, contraseñas, roles y 2FA.');
echo "OK: base exclusiva, usuario limitado y carga idempotente sin cambios a cuentas ni campañas.\n";
