<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Reservation extends Model implements Rental
{
    use HasFactory;

    protected $fillable = [
        'notes',
        'organisation_id',
        'user_id',
        'from',
        'to',
        'submitted_at',
        'fulfilled_at',
    ];

    protected $casts = [
        'from' => 'datetime',
        'to' => 'datetime',
        'submitted_at' => 'datetime',
        'fulfilled_at' => 'datetime',
    ];

    public function isFulfilled(): bool
    {
        return $this->fulfilled_at !== null;
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organisation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function reservationItemStacks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReservationItemStack::class);
    }

    public function itemStackNames(): Collection
    {
        return $this->reservationItemStacks()
            ->join('item_stacks', 'item_stack_id', '=', 'item_stacks.id')
            ->pluck('name');
    }

    public function itemStackNamesString(): string
    {
        return implode(', ', $this->itemStackNames()->toArray());
    }

    public function isOpen(): bool
    {
        return !$this->isFulfilled();
    }

    public function getFinishedAtAttribute(): Carbon
    {
        return $this->fulfilled_at;
    }

    /**
     * Filters for the manager list of reservations.
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query->when($filters['user'] ?? null, function (Builder $query, $value) {
            $query->whereHas('user', fn (Builder $query) => $query->where('name', 'LIKE', "%{$value}%")
                ->orWhere('email', 'LIKE', "%{$value}%"));
        });

        $query->when($filters['organisation'] ?? null, function (Builder $query, $value) {
            if ($value === 'none') {
                $query->whereNull('reservations.organisation_id');
            } else {
                $query->where('reservations.organisation_id', '=', (int) $value);
            }
        });

        $query->when($filters['status'] ?? null, function (Builder $query, $value) {
            match ($value) {
                'open' => $query->whereNull('fulfilled_at'),
                'fulfilled' => $query->whereNotNull('fulfilled_at'),
                default => null,
            };
        });

        $query->when($filters['date'] ?? null, function (Builder $query, $value) {
            // reservations, which are active on the given day
            $query->whereDate('from', '<=', $value)->whereDate('to', '>=', $value);
        });
    }

    /**
     * Sorting for the manager list of reservations.
     */
    public function scopeSort(Builder $query, ?string $field, ?string $direction): void
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        match ($field) {
            'id' => $query->orderBy('reservations.id', $direction),
            'to' => $query->orderBy('to', $direction),
            'submitted_at' => $query->orderBy('submitted_at', $direction),
            'user' => $query->orderBy(User::select('name')->whereColumn('users.id', 'reservations.user_id'), $direction),
            'organisation' => $query->orderBy(Organisation::select('name')->whereColumn('organisations.id', 'reservations.organisation_id'), $direction),
            'from' => $query->orderBy('from', $direction),
            default => $query->orderByRaw('fulfilled_at IS NOT NULL')->orderBy('from'),
        };
    }
}
