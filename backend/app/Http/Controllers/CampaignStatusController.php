<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CampaignStatusController extends Controller
{
    public function submit(Request $request, Campaign $campaign): JsonResponse
    {
        return $this->transition($request, $campaign, 'submit', Campaign::IN_REVIEW, 'submitted');
    }

    public function requestChanges(Request $request, Campaign $campaign): JsonResponse
    {
        Gate::authorize('review', $campaign);
        $data = $request->validate(['comment' => ['required', 'string', 'max:5000']]);

        return $this->transition($request, $campaign, 'review', Campaign::CHANGES_REQUESTED, 'changes_requested', $data['comment']);
    }

    public function approve(Request $request, Campaign $campaign): JsonResponse
    {
        return $this->transition($request, $campaign, 'review', Campaign::APPROVED, 'approved');
    }

    private function transition(Request $request, Campaign $campaign, string $ability, string $status, string $action, ?string $comment = null): JsonResponse
    {
        $updated = DB::transaction(function () use ($request, $campaign, $ability, $status, $action, $comment) {
            $locked = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            Gate::authorize($ability, $locked);
            abort_unless($locked->canTransitionTo($status), 409, 'La transición no está permitida desde el estado actual.');

            $previousStatus = $locked->status;
            $locked->status = $status;
            if ($status === Campaign::IN_REVIEW) {
                $locked->submitted_at = now();
            }
            $locked->save();
            $locked->histories()->create([
                'user_id' => $request->user()->id,
                'action' => $action,
                'comment' => $comment,
                'from_status' => $previousStatus,
                'to_status' => $status,
            ]);

            return $locked;
        });

        return response()->json($updated->load([
            'agency:id,name', 'client:id,name', 'histories.user:id,name',
        ]));
    }
}
