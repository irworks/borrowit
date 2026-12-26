<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail, HasLocalePreference
{
    use HasApiTokens, HasFactory, HasFilters, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'password',
        'phone',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Used by Laravel to send mails and notifications in the language of the user.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale ?: null;
    }

    public function reservations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function organisation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function hasCurrentReservation(): bool
    {
        return $this->reservations()
            ->whereNull(['submitted_at', 'fulfilled_at'])
            ->exists();
    }

    public function getCreatedAtStringAttribute(): string
    {
        return $this->created_at?->format(config('app.time_format')) ?? '';
    }

    public function getLastLoginAtStringAttribute(): string
    {
        return $this->last_login_at?->format(config('app.time_format')) ?? '-';
    }

    public function scopeFilter($query, array $filters)
    {
        $this->addLikeFilter($query, $filters, 'name');
        $this->addLikeFilter($query, $filters, 'email');
        $this->addLikeFilter($query, $filters, 'phone');

        $query->when($filters['role'] ?? null, function (Builder $query, $value) {
            $query->where('role', '=', $value);
        });

        $query->when($filters['organisation'] ?? null, function (Builder $query, $value) {
            if ($value === 'none') {
                $query->whereNull('organisation_id');
            } else {
                $query->where('organisation_id', '=', (int) $value);
            }
        });

        $query->when($filters['active'] ?? null, function (Builder $query, $value) {
            $query->where('active', '=', ($value === 'true'));
        });
    }
}
