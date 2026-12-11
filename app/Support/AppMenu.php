<?php

namespace App\Support;

use App\Models\User;

class AppMenu
{
    public static function sections(): array
    {
        return [
            'Pembelajaran' => [
                ['label' => 'Kelas saya', 'route' => 'classes.mine', 'match' => 'classes.mine|classes.show|assignments.*|quizzes.*|threads.*', 'can' => 'learn|teach', 'icon' => 'presentation', 'badge' => 'todo'],
            ],
            'Pengelolaan' => [
                ['label' => 'Semua kelas', 'route' => 'manage.classes', 'match' => 'manage.classes', 'can' => 'classes.manage', 'icon' => 'layers'],
                ['label' => 'Mata kuliah', 'route' => 'manage.courses', 'match' => 'manage.courses', 'can' => 'classes.manage', 'icon' => 'book'],
                ['label' => 'Pengguna kelas', 'route' => 'manage.people', 'match' => 'manage.people', 'can' => 'classes.manage', 'icon' => 'users'],
            ],
        ];
    }

    public static function hasProfile(User $user, string $requires): bool
    {
        return true;
    }
}
