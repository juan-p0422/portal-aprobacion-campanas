<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Campaign::class);
        $filters = $request->validate(['status' => ['nullable', Rule::in([
            Campaign::DRAFT, Campaign::IN_REVIEW, Campaign::CHANGES_REQUESTED, Campaign::APPROVED,
        ])]]);

        return response()->json(Campaign::query()
            ->visibleTo($request->user())
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with(['agency:id,name', 'client:id,name'])
            ->orderByDesc('id')->paginate(10));
    }

    public function clients(): JsonResponse
    {
        Gate::authorize('create', Campaign::class);

        return response()->json(User::where('role', User::CLIENT)->orderBy('name')->get(['id', 'name']));
    }

    public function show(Campaign $campaign): JsonResponse
    {
        Gate::authorize('view', $campaign);

        return $this->details($campaign);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Campaign::class);
        $data = $this->validatedData($request);

        $campaign = DB::transaction(function () use ($data, $request) {
            $campaign = Campaign::create([
                ...$data,
                'agency_id' => $request->user()->id,
                'status' => Campaign::DRAFT,
            ]);
            $campaign->histories()->create([
                'user_id' => $request->user()->id, 'action' => 'created',
                'from_status' => null, 'to_status' => Campaign::DRAFT,
            ]);

            return $campaign;
        });

        return $this->details($campaign, 201);
    }

    public function update(Request $request, Campaign $campaign): JsonResponse
    {
        Gate::authorize('update', $campaign);
        $data = $this->validatedData($request, true);

        $updated = DB::transaction(function () use ($data, $request, $campaign) {
            $locked = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $locked);
            abort_unless($locked->isEditable(), 409, 'Solo se edita un borrador o una campaña con cambios solicitados.');

            if (isset($data['client_id']) && (int) $data['client_id'] !== $locked->client_id
                && ($locked->status !== Campaign::DRAFT || $locked->submitted_at !== null)) {
                throw ValidationException::withMessages(['client_id' => 'El cliente solo se cambia antes del primer envío.']);
            }

            $locked->fill($data);
            if ($locked->isDirty()) {
                $locked->save();
                $locked->histories()->create([
                    'user_id' => $request->user()->id, 'action' => 'updated',
                    'from_status' => $locked->status, 'to_status' => $locked->status,
                ]);
            }

            return $locked;
        });

        return $this->details($updated);
    }

    private function validatedData(Request $request, bool $partial = false): array
    {
        $presence = $partial ? ['sometimes', 'required'] : ['required'];

        return $request->validate([
            'title' => [...$presence, 'string', 'max:255'],
            'description' => [...$presence, 'string', 'max:10000'],
            'client_id' => [...$presence, 'integer', Rule::exists('users', 'id')->where('role', User::CLIENT)],
            'agency_id' => ['missing'],
            'status' => ['missing'],
            'submitted_at' => ['missing'],
        ]);
    }

    private function details(Campaign $campaign, int $status = 200): JsonResponse
    {
        return response()->json($campaign->load([
            'agency:id,name', 'client:id,name', 'histories.user:id,name',
        ]), $status);
    }
}
