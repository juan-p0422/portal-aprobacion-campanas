<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || strlen((string) config('demo.password')) < 12) {
            throw new RuntimeException('Define DEMO_PASSWORD de al menos 12 caracteres en el entorno local.');
        }

        DB::transaction(function () {
            $users = [];
            foreach ([
                ['Agencia Horizonte', 'agencia@example.test', User::AGENCY],
                ['Cliente Aurora', 'aurora@example.test', User::CLIENT],
                ['Cliente Nube', 'nube@example.test', User::CLIENT],
            ] as [$name, $email, $role]) {
                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name, 'role' => $role, 'password' => config('demo.password'),
                ]);
                if ($user->role !== $role) {
                    throw new RuntimeException('Una cuenta demo existente tiene otro rol; revisa sus datos.');
                }
                $users[] = $user;
            }

            [$agency, $aurora, $nube] = $users;
            foreach ([
                [$aurora, 'Lanzamiento Aurora', true],
                [$nube, 'Temporada Nube', true],
                [$aurora, 'Borrador Aurora', false],
            ] as [$client, $title, $submitted]) {
                $campaign = Campaign::firstOrCreate(['agency_id' => $agency->id, 'title' => $title], [
                    'client_id' => $client->id,
                    'description' => 'Contenido ficticio para practicar la revisión de campañas.',
                    'status' => $submitted ? Campaign::IN_REVIEW : Campaign::DRAFT,
                    'submitted_at' => $submitted ? now() : null,
                ]);
                $campaign->histories()->firstOrCreate([
                    'user_id' => $agency->id, 'action' => 'created',
                ], ['comment' => 'Campaña ficticia creada.']);
                if ($submitted) {
                    $campaign->histories()->firstOrCreate([
                        'user_id' => $agency->id, 'action' => 'submitted',
                    ], ['comment' => 'Enviada a revisión como dato de demostración.']);
                }
            }
        });
    }
}
