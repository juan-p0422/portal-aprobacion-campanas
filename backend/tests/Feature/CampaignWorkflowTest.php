<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CampaignWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(User $agency, User $client, string $status = Campaign::DRAFT): Campaign
    {
        return Campaign::create([
            'agency_id' => $agency->id, 'client_id' => $client->id,
            'title' => 'Campaña de prueba', 'description' => 'Texto ficticio',
            'status' => $status, 'submitted_at' => $status === Campaign::DRAFT ? null : now(),
        ]);
    }

    public function test_full_flow_creates_updates_submits_requests_changes_resubmits_and_approves_once(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $created = $this->actingAs($agency)->postJson('/api/campaigns', [
            'title' => 'Campaña Aurora', 'description' => 'Primera versión', 'client_id' => $client->id,
        ])->assertCreated()->assertJsonPath('status', Campaign::DRAFT)
            ->assertJsonPath('agency_id', $agency->id)->assertJsonPath('histories.0.action', 'created');
        $id = $created->json('id');
        $base = '/api/campaigns/'.$id;

        $this->actingAs($client)->getJson('/api/campaigns')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($base)->assertForbidden();
        $this->actingAs($agency)->patchJson($base, ['description' => 'Borrador corregido'])->assertOk();
        $this->postJson($base.'/submit')->assertOk()->assertJsonPath('status', Campaign::IN_REVIEW)
            ->assertJsonPath('histories.2.from_status', Campaign::DRAFT)
            ->assertJsonPath('histories.2.to_status', Campaign::IN_REVIEW);
        $this->patchJson($base, ['title' => 'No permitido'])->assertConflict();
        $this->postJson($base.'/submit')->assertConflict();

        $this->actingAs($client)->getJson('/api/campaigns')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($base)->assertOk();
        $this->postJson($base.'/request-changes', ['comment' => 'Ajustar el titular.'])
            ->assertOk()->assertJsonPath('status', Campaign::CHANGES_REQUESTED)
            ->assertJsonPath('histories.3.comment', 'Ajustar el titular.');

        $this->actingAs($agency)->patchJson($base, ['title' => 'Titular ajustado'])->assertOk()
            ->assertJsonPath('status', Campaign::CHANGES_REQUESTED);
        $this->postJson($base.'/submit')->assertOk()->assertJsonPath('status', Campaign::IN_REVIEW);
        $this->actingAs($client)->postJson($base.'/approve')->assertOk()
            ->assertJsonPath('status', Campaign::APPROVED)
            ->assertJsonPath('histories.6.action', 'approved')
            ->assertJsonPath('histories.6.from_status', Campaign::IN_REVIEW)
            ->assertJsonPath('histories.6.to_status', Campaign::APPROVED);
        $this->postJson($base.'/approve')->assertConflict();
        $this->postJson($base.'/request-changes', ['comment' => 'No reabrir.'])->assertConflict();

        $this->actingAs($agency)->patchJson($base, ['title' => 'No modificar aprobada'])->assertConflict();
        $this->postJson($base.'/submit')->assertConflict();
        $this->assertDatabaseHas('campaigns', ['id' => $id, 'status' => Campaign::APPROVED, 'title' => 'Titular ajustado']);
        $this->assertSame(7, CampaignHistory::where('campaign_id', $id)->count());
        $this->assertSame(1, CampaignHistory::where('campaign_id', $id)->where('action', 'approved')->count());
    }

    public function test_foreign_client_cannot_list_read_or_decide_campaign(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $foreign = User::factory()->create();
        $campaign = $this->campaign($agency, $client, Campaign::IN_REVIEW);
        $base = '/api/campaigns/'.$campaign->id;

        $this->actingAs($foreign)->getJson('/api/campaigns')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($base)->assertForbidden();
        $this->postJson($base.'/approve')->assertForbidden();
        $this->postJson($base.'/request-changes', ['comment' => 'No autorizado.'])->assertForbidden();
        $this->assertSame(0, $campaign->histories()->count());
        $this->assertSame(Campaign::IN_REVIEW, $campaign->fresh()->status);
    }

    public function test_request_changes_requires_a_nonempty_comment_and_does_not_change_state(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $campaign = $this->campaign($agency, $client, Campaign::IN_REVIEW);
        $this->actingAs($client);
        foreach ([[], ['comment' => ''], ['comment' => '   '], ['comment' => str_repeat('x', 5001)]] as $payload) {
            $this->postJson('/api/campaigns/'.$campaign->id.'/request-changes', $payload)
                ->assertUnprocessable()->assertJsonValidationErrors('comment');
        }
        $this->assertSame(Campaign::IN_REVIEW, $campaign->fresh()->status);
        $this->assertSame(0, $campaign->histories()->count());
    }

    public function test_role_and_ownership_checks_protect_every_write_action(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $otherAgency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $draft = $this->campaign($agency, $client);
        $review = $this->campaign($agency, $client, Campaign::IN_REVIEW);

        $this->actingAs($client)->postJson('/api/campaigns', [])->assertForbidden();
        foreach ([$client, $otherAgency] as $outsider) {
            $this->actingAs($outsider)->patchJson('/api/campaigns/'.$draft->id, ['title' => 'Ajena'])->assertForbidden();
            $this->postJson('/api/campaigns/'.$draft->id.'/submit')->assertForbidden();
        }
        $this->actingAs($agency)->postJson('/api/campaigns/'.$review->id.'/approve')->assertForbidden();
        $this->postJson('/api/campaigns/'.$review->id.'/request-changes', ['comment' => 'Sin permiso'])->assertForbidden();
        $this->actingAs($client)->postJson('/api/campaigns/'.$draft->id.'/approve')->assertForbidden();
        $this->postJson('/api/campaigns/'.$draft->id.'/request-changes', ['comment' => 'No enviada'])->assertForbidden();
        $this->assertSame(0, CampaignHistory::count());
    }

    public function test_create_validation_rejects_wrong_role_and_reserved_fields(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $this->actingAs($agency)->postJson('/api/campaigns', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'client_id']);
        $valid = ['title' => 'Ficticia', 'description' => 'Contenido', 'client_id' => $client->id];
        foreach ([$agency->id, 999999] as $invalidClient) {
            $this->postJson('/api/campaigns', [...$valid, 'client_id' => $invalidClient])
                ->assertUnprocessable()->assertJsonValidationErrors('client_id');
        }
        foreach (['agency_id', 'status', 'submitted_at'] as $reserved) {
            $this->postJson('/api/campaigns', [...$valid, $reserved => null])
                ->assertUnprocessable()->assertJsonValidationErrors($reserved);
        }
        $this->postJson('/api/campaigns', [...$valid, 'title' => str_repeat('x', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson('/api/campaigns', [...$valid, 'description' => str_repeat('x', 10001)])
            ->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->assertSame(0, Campaign::count());
        $this->assertSame(0, CampaignHistory::count());
    }

    public function test_update_only_accepts_content_and_client_changes_before_first_submission(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $newClient = User::factory()->create();
        $campaign = $this->campaign($agency, $client);
        $base = '/api/campaigns/'.$campaign->id;
        $this->actingAs($agency)->patchJson($base, ['client_id' => $newClient->id])->assertOk();
        foreach (['agency_id', 'status', 'submitted_at'] as $reserved) {
            $this->patchJson($base, [$reserved => null])->assertUnprocessable()->assertJsonValidationErrors($reserved);
        }
        $this->patchJson($base, ['client_id' => $agency->id])->assertUnprocessable();
        $count = $campaign->histories()->count();
        $this->patchJson($base, [])->assertOk();
        $this->patchJson($base, ['client_id' => $newClient->id])->assertOk();
        $this->assertSame($count, $campaign->histories()->count());

        $this->postJson($base.'/submit')->assertOk();
        $this->actingAs($newClient)->postJson($base.'/request-changes', ['comment' => 'Ajustar.'])->assertOk();
        $this->actingAs($agency)->patchJson($base, ['client_id' => $client->id])
            ->assertUnprocessable()->assertJsonValidationErrors('client_id');
        $this->assertSame($newClient->id, $campaign->fresh()->client_id);
    }

    public function test_client_cannot_decide_again_until_agency_resubmits(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $campaign = $this->campaign($agency, $client, Campaign::CHANGES_REQUESTED);
        $base = '/api/campaigns/'.$campaign->id;
        $this->actingAs($client)->postJson($base.'/approve')->assertConflict();
        $this->postJson($base.'/request-changes', ['comment' => 'Repetida.'])->assertConflict();
        $this->assertSame(0, $campaign->histories()->count());
    }

    public function test_history_failure_rolls_back_approval(): void
    {
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $client = User::factory()->create();
        $campaign = $this->campaign($agency, $client, Campaign::IN_REVIEW);
        CampaignHistory::creating(function () {
            throw new RuntimeException('Fallo simulado de historial en prueba');
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($client)->postJson('/api/campaigns/'.$campaign->id.'/approve');
            $this->fail('La excepción del historial debía impedir la aprobación.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Fallo simulado de historial en prueba', $exception->getMessage());
        } finally {
            CampaignHistory::flushEventListeners();
        }
        $this->assertSame(Campaign::IN_REVIEW, $campaign->fresh()->status);
        $this->assertSame(0, $campaign->histories()->count());
    }

    public function test_guest_writes_are_rejected_and_unknown_campaign_is_not_found(): void
    {
        $this->postJson('/api/campaigns', [])->assertUnauthorized();
        $this->patchJson('/api/campaigns/999999', [])->assertUnauthorized();
        foreach (['submit', 'approve', 'request-changes'] as $action) {
            $this->postJson('/api/campaigns/999999/'.$action, [])->assertUnauthorized();
        }
        $agency = User::factory()->create(['role' => User::AGENCY]);
        $this->actingAs($agency)->patchJson('/api/campaigns/999999', [])->assertNotFound();
        $this->postJson('/api/campaigns/999999/submit')->assertNotFound();
    }
}
