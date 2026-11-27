<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory;

    // Seluruh kolom shift diisi dari sesi & waktu server lewat Action, bukan input form pengguna (K5).
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForCashier(Builder $query, User|int $cashier): Builder
    {
        $cashierId = $cashier instanceof User ? $cashier->id : $cashier;

        return $query->where('user_id', $cashierId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpenFor(Builder $query, User|int $cashier): Builder
    {
        return $query->forCashier($cashier)->open();
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function status(): ShiftStatus
    {
        return $this->isOpen() ? ShiftStatus::Terbuka : ShiftStatus::Selesai;
    }
}
