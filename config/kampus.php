<?php

return [
    'app_title' => env('KAMPUS_APP_TITLE', 'E-Learning'),
    'app_tagline' => env('KAMPUS_APP_TAGLINE', 'Kelas kuliah daring: materi per pertemuan, pengumpulan tugas, kuis berwaktu dengan nilai otomatis, dan forum diskusi dosen dan mahasiswa.'),
    'login_hint' => env('KAMPUS_LOGIN_HINT', 'Mahasiswa dan dosen: masuk dengan akun kampus.'),
    'quick_accounts' => [
        'mahasiswa@kampus.test' => 'Mahasiswa', 'dosen@kampus.test' => 'Dosen', 'admin.elearning@kampus.test' => 'Pengelola', 'admin@kampus.test' => 'Admin',
    ],
    'developer' => [
        'name' => env('KAMPUS_DEVELOPER_NAME', 'Daman Sembiring'),
        'url' => env('KAMPUS_DEVELOPER_URL', 'https://github.com/damannsembiring23'),
    ],
    'support_contact' => env('KAMPUS_SUPPORT_CONTACT', 'Helpdesk e-learning: (061) 456 7890'),
    'version' => env('KAMPUS_VERSION', '1.0.0'),
    'demo' => (bool) env('KAMPUS_DEMO', false),
    'max_upload_kb' => 10240,
];
