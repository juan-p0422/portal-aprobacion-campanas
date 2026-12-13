<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EmbeddedDemoSeeder extends Seeder
{
    public function run(): void
    {
        $connection = DB::connection();
        $actual = $connection->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account');
        if (! config('demo.embedded') || ! app()->environment('production')
            || $connection->getDriverName() !== 'mysql' || $connection->getConfig('host') !== '127.0.0.1'
            || $actual->db !== 'portal_campanas_demo' || $actual->account !== 'portal_demo@127.0.0.1') {
            throw new RuntimeException('Carga bloqueada: solo se permite la base interna de la demo Render.');
        }

        DB::transaction(function () {
            // Una base usada se conserva completa, incluso si se editaron o eliminaron datos de demo.
            if (User::exists() || Campaign::exists() || CampaignHistory::exists()) {
                return;
            }
            $users = [];
            foreach ([
                ['Agencia Horizonte', 'agencia@example.test', User::AGENCY, 'agency_password'],
                ['Cliente Aurora', 'aurora@example.test', User::CLIENT, 'aurora_password'],
                ['Cliente Nube', 'nube@example.test', User::CLIENT, 'nube_password'],
            ] as [$name, $email, $role, $key]) {
                $password = config('demo.'.$key);
                if (! is_string($password) || strlen($password) < 16) {
                    throw new RuntimeException('Define contraseñas privadas de demo de al menos 16 caracteres.');
                }
                $users[] = User::create(compact('name', 'email', 'role', 'password'));
            }
            [$agency, $aurora, $nube] = $users;
            foreach ([[$aurora, 'Lanzamiento Aurora', true], [$nube, 'Temporada Nube', true], [$aurora, 'Borrador Aurora', false]] as [$client, $title, $submitted]) {
                $campaign = Campaign::create([
                    'agency_id' => $agency->id, 'client_id' => $client->id, 'title' => $title,
                    'description' => 'Contenido ficticio para practicar la revisión de campañas.',
                    'status' => $submitted ? Campaign::IN_REVIEW : Campaign::DRAFT,
                    'submitted_at' => $submitted ? now() : null,
                ]);
                $campaign->histories()->create([
                    'user_id' => $agency->id, 'action' => 'created', 'comment' => 'Campaña ficticia creada.',
                    'to_status' => Campaign::DRAFT,
                ]);
                if ($submitted) {
                    $campaign->histories()->create([
                        'user_id' => $agency->id, 'action' => 'submitted', 'comment' => 'Enviada a revisión como demostración.',
                        'from_status' => Campaign::DRAFT, 'to_status' => Campaign::IN_REVIEW,
                    ]);
                }
            }
        });
    }
}
