<?php

declare(strict_types=1);

namespace App\Support;

// Menghasilkan daftar nomor halaman ringkas (tampil semua bila <= 7, elipsis bila > 7) untuk x-ui.pagination.
class PaginationNumbers
{
    /**
     * @return list<int|string>
     */
    public static function for(int $currentPage, int $lastPage): array
    {
        if ($lastPage <= 1) {
            return [];
        }

        if ($lastPage <= 7) {
            return range(1, $lastPage);
        }

        if ($currentPage <= 4) {
            return [...range(1, 5), '...', $lastPage];
        }

        if ($currentPage >= $lastPage - 3) {
            return [1, '...', ...range($lastPage - 4, $lastPage)];
        }

        return [1, '...', $currentPage - 1, $currentPage, $currentPage + 1, '...', $lastPage];
    }
}
