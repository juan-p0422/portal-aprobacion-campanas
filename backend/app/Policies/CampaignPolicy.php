<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [User::AGENCY, User::CLIENT], true);
    }

    public function view(User $user, Campaign $campaign): bool
    {
        if ($user->role === User::AGENCY) {
            return $campaign->agency_id === $user->id;
        }

        return $user->role === User::CLIENT
            && $campaign->client_id === $user->id
            && $campaign->submitted_at !== null
            && $campaign->status !== Campaign::DRAFT;
    }

    public function create(User $user): bool
    {
        return $user->role === User::AGENCY;
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $user->role === User::AGENCY && $campaign->agency_id === $user->id;
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign) && $campaign->isEditable();
    }

    public function submit(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign);
    }

    public function review(User $user, Campaign $campaign): bool
    {
        return $user->role === User::CLIENT
            && $campaign->client_id === $user->id
            && $campaign->submitted_at !== null;
    }
}
