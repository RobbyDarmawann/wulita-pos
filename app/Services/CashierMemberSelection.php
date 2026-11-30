<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;

// Member terpilih di layar kasir disimpan di sesi server agar member_id tidak pernah diterima dari klien (K2).
class CashierMemberSelection
{
    private const SESSION_KEY = 'kasir.member_terpilih';

    public function select(Member $member): void
    {
        session()->put(self::SESSION_KEY, $member->id);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function current(): ?Member
    {
        $memberId = session(self::SESSION_KEY);

        if (! is_int($memberId)) {
            return null;
        }

        return Member::query()
            ->select(['id', 'name', 'phone', 'level', 'points_balance'])
            ->find($memberId);
    }
}
