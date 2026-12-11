<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/** Data yang bisa dicari lewat Ctrl K di aplikasi ini. */
class AppSearch
{
    public static function label(): string
    {
        return 'Data';
    }

    public static function placeholder(): string
    {
        return 'Cari menu…';
    }

    /** @return Collection<int, array{label: string, sub: string, url: string}> */
    public static function search(User $user, string $term): Collection
    {
        return collect();
    }
}
