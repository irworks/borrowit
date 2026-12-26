<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Booking extends Model implements Rental
{
    use HasFactory;

    protected $fillable = [
        'notes',
        'organisation_id',
        'user_id',
        'manager_id',
        'from',
        'to',
        'reservation_id',
    ];

    protected $casts = [
        'from' => 'datetime',
        'to' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organisation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function manager(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function itemStackNames(): Collection
    {
        return $this->items()
            ->selectRaw("CONCAT(item_stacks.name, ' (', items.name, ')') AS full_name")
            ->join('items', 'booking_items.item_id', '=', 'items.id')
            ->join('item_stacks', 'items.item_stack_id', '=', 'item_stacks.id')
            ->pluck('full_name');
    }

    public function itemStackNamesString(): string
    {
        return implode(', ', $this->itemStackNames()->toArray());
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    public function isOpen(): bool
    {
        return !$this->isReturned();
    }

    public function getFinishedAtAttribute()
    {
        return $this->returned_at;
    }

    /**
     * Filters for the manager list of bookings. By default, only open bookings are shown.
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query->when($filters['user'] ?? null, function (Builder $query, $value) {
            $query->whereHas('user', fn (Builder $query) => $query->where('name', 'LIKE', "%{$value}%")
                ->orWhere('email', 'LIKE', "%{$value}%"));
        });

        $query->when($filters['organisation'] ?? null, function (Builder $query, $value) {
            if ($value === 'none') {
                $query->whereNull('bookings.organisation_id');
            } else {
                $query->where('bookings.organisation_id', '=', (int) $value);
            }
        });

        match ($filters['status'] ?? 'open') {
            'returned' => $query->whereNotNull('returned_at'),
            'overdue' => $query->whereNull('returned_at')->where('to', '<', now()),
            'all' => null,
            default => $query->whereNull('returned_at'),
        };

        $query->when($filters['date'] ?? null, function (Builder $query, $value) {
            $query->whereDate('from', '<=', $value)->whereDate('to', '>=', $value);
        });
    }

    /**
     * Sorting for the manager list of bookings.
     */
    public function scopeSort(Builder $query, ?string $field, ?string $direction): void
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        match ($field) {
            'id' => $query->orderBy('bookings.id', $direction),
            'from' => $query->orderBy('from', $direction),
            'user' => $query->orderBy(User::select('name')->whereColumn('users.id', 'bookings.user_id'), $direction),
            'organisation' => $query->orderBy(Organisation::select('name')->whereColumn('organisations.id', 'bookings.organisation_id'), $direction),
            'to' => $query->orderBy('to', $direction),
            default => $query->orderBy('to')->orderBy('from'),
        };
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->to->isPast();
    }
}
