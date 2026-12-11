<?php

namespace App\Support;

class AppAccess
{
    public const PERMISSIONS = [
        'learn' => 'Mahasiswa: mengikuti kelas, mengumpulkan tugas, mengerjakan kuis, forum',
        'teach' => 'Dosen: mengelola materi, tugas, kuis, forum, dan nilai kelasnya',
        'classes.manage' => 'Mengelola mata kuliah, kelas, dan peserta',
    ];

    public const ROLES = [
        'mahasiswa' => ['dashboard.view', 'learn'],
        'dosen' => ['dashboard.view', 'teach'],
        'admin-elearning' => ['dashboard.view', 'classes.manage', 'master.manage', 'announcements.manage', 'reports.view'],
    ];
}
