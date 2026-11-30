<?php

namespace App\Models;

use Database\Factories\PointHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointHistory extends Model
{
    /** @use HasFactory<PointHistoryFactory> */
    use HasFactory;

    // Buku besar poin hanya boleh ditulis lewat Action tervalidasi di dalam transaksi DB (K5).
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<Redemption, $this>
     */
    public function redemption(): BelongsTo
    {
        return $this->belongsTo(Redemption::class);
    }

    public function referenceCode(): string
    {
        if ($this->relationLoaded('transaction') && $this->transaction !== null) {
            return $this->transaction->code;
        }

        if ($this->relationLoaded('redemption') && $this->redemption !== null) {
            return $this->redemption->code;
        }

        return '—';
    }
}
