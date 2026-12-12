<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    public const DRAFT = 'draft';

    public const IN_REVIEW = 'in_review';

    public const CHANGES_REQUESTED = 'changes_requested';

    public const APPROVED = 'approved';

    protected $fillable = ['agency_id', 'client_id', 'title', 'description', 'status', 'submitted_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::CHANGES_REQUESTED], true);
    }

    public function canTransitionTo(string $status): bool
    {
        return match ($this->status) {
            self::DRAFT, self::CHANGES_REQUESTED => $status === self::IN_REVIEW,
            self::IN_REVIEW => in_array($status, [self::CHANGES_REQUESTED, self::APPROVED], true),
            default => false,
        };
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agency_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CampaignHistory::class)->orderBy('id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === User::AGENCY) {
            return $query->where('agency_id', $user->id);
        }

        if ($user->role === User::CLIENT) {
            return $query->where('client_id', $user->id)
                ->whereNotNull('submitted_at')->where('status', '!=', self::DRAFT);
        }

        return $query->whereRaw('1 = 0');
    }
}
