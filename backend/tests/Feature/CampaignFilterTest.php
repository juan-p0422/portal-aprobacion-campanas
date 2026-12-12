<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_filter_applies_before_pagination_and_keeps_visibility_rules(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $other = User::factory()->create();
        foreach (range(1, 12) as $number) {
            Campaign::create([
                'agency_id' => $agency->id, 'client_id' => $client->id,
                'title' => 'Borrador '.$number, 'description' => 'Ficticia',
            ]);
        }
        $own = Campaign::create([
            'agency_id' => $agency->id, 'client_id' => $client->id,
            'title' => 'Visible', 'description' => 'Ficticia',
            'status' => Campaign::IN_REVIEW, 'submitted_at' => now(),
        ]);
        Campaign::create([
            'agency_id' => $agency->id, 'client_id' => $other->id,
            'title' => 'Ajena', 'description' => 'Ficticia',
            'status' => Campaign::IN_REVIEW, 'submitted_at' => now(),
        ]);

        $this->actingAs($agency)->getJson('/api/campaigns?status=draft&page=2')->assertOk()
            ->assertJsonPath('total', 12)->assertJsonCount(2, 'data');
        $this->actingAs($client)->getJson('/api/campaigns?status=in_review')->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/campaigns?status=draft')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_status_filter_rejects_unknown_values(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/campaigns?status=unknown')
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_only_agency_can_get_client_options_without_sensitive_fields(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $clients = User::factory()->count(2)->create();
        $this->getJson('/api/clients')->assertUnauthorized();
        $this->actingAs($clients[0])->getJson('/api/clients')->assertForbidden();
        $this->actingAs($agency)->getJson('/api/clients')->assertOk()->assertJsonCount(2)
            ->assertJsonStructure([['id', 'name']])->assertJsonMissingPath('0.password')
            ->assertJsonMissingPath('0.email')->assertJsonMissing(['id' => $agency->id]);
    }
}
