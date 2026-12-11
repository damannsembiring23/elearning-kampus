<?php

namespace App\Support;

class PublicNav
{
    public static function items(): array
    {
        return [
            ['label' => 'Cara memakai', 'href' => route('public.home').'#cara', 'active' => false],
            ['label' => 'Pengumuman', 'href' => route('public.announcements'), 'active' => request()->routeIs('public.announcements', 'public.announcement')],
            ['label' => 'Kontak', 'href' => route('public.home').'#kontak', 'active' => false],
        ];
    }

    public static function sitemap(): array
    {
        return [];
    }

    public static function cta(): array
    {
        return [['Masuk ke kelas', route('login')]];
    }
}
