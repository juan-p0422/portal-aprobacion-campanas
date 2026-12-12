<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CampaignAccessTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(User $agency, User $client, string $status = 'in_review', bool $submitted = true): Campaign
    {
        return Campaign::create([
            'agency_id' => $agency->id, 'client_id' => $client->id,
            'title' => 'Campaña ficticia', 'description' => 'Contenido de prueba',
            'status' => $status, 'submitted_at' => $submitted ? now() : null,
        ]);
    }

    public function test_client_list_and_direct_details_exclude_foreign_and_unsent_campaigns(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $other = User::factory()->create();
        $own = $this->campaign($agency, $client);
        $foreign = $this->campaign($agency, $other);
        $draft = $this->campaign($agency, $client, 'draft', false);
        $unsent = $this->campaign($agency, $client, 'in_review', false);
        $inconsistentDraft = $this->campaign($agency, $client, 'draft', true);
        $own->histories()->create(['user_id' => $agency->id, 'action' => 'submitted', 'comment' => 'Revisar']);

        $this->actingAs($client)->getJson('/api/campaigns')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/campaigns/'.$own->id)->assertOk()
            ->assertJsonPath('histories.0.action', 'submitted')
            ->assertJsonPath('client.id', $client->id);
        foreach ([$foreign, $draft, $unsent, $inconsistentDraft] as $hidden) {
            $this->getJson('/api/campaigns/'.$hidden->id)->assertForbidden();
        }

        $this->actingAs($other)->getJson('/api/campaigns')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $foreign->id);
        $this->getJson('/api/campaigns/'.$own->id)->assertForbidden();
    }

    public function test_client_can_still_read_assigned_campaigns_after_review(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        foreach (['changes_requested', 'approved'] as $status) {
            $campaign = $this->campaign($agency, $client, $status);
            $this->actingAs($client)->getJson('/api/campaigns/'.$campaign->id)->assertOk();
        }
        $this->getJson('/api/campaigns')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_agency_only_lists_and_manages_its_own_campaigns(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $otherAgency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $own = $this->campaign($agency, $client, 'draft', false);
        $foreign = $this->campaign($otherAgency, $client);

        $this->actingAs($agency)->getJson('/api/campaigns')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/campaigns/'.$own->id)->assertOk();
        $this->getJson('/api/campaigns/'.$foreign->id)->assertForbidden();
        foreach (['update', 'delete'] as $ability) {
            $this->assertTrue(Gate::forUser($agency)->allows($ability, $own));
            $this->assertFalse(Gate::forUser($otherAgency)->allows($ability, $own));
            $this->assertFalse(Gate::forUser($client)->allows($ability, $own));
        }
        $this->assertTrue(Gate::forUser($agency)->allows('create', Campaign::class));
        $this->assertFalse(Gate::forUser($client)->allows('create', Campaign::class));
    }

    public function test_relations_connect_campaign_creator_client_and_history_actor(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $campaign = $this->campaign($agency, $client);
        $history = $campaign->histories()->create(['user_id' => $agency->id, 'action' => 'created']);
        $this->assertTrue($campaign->agency->is($agency));
        $this->assertTrue($campaign->client->is($client));
        $this->assertTrue($agency->createdCampaigns->first()->is($campaign));
        $this->assertTrue($client->assignedCampaigns->first()->is($campaign));
        $this->assertTrue($history->campaign->is($campaign));
        $this->assertTrue($history->user->is($agency));
        $this->assertTrue($agency->campaignHistories->first()->is($history));
    }

    public function test_campaign_foreign_keys_reject_nonexistent_users(): void
    {
        $this->expectException(QueryException::class);
        Campaign::create([
            'agency_id' => 999999, 'client_id' => 999998,
            'title' => 'Inválida', 'description' => 'Sin usuarios',
        ]);
    }

    public function test_user_with_campaign_cannot_be_deleted_accidentally(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $this->campaign($agency, User::factory()->create());
        $this->expectException(QueryException::class);
        $agency->delete();
    }
}
