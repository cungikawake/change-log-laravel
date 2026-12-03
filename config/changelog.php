<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Changelog
    |--------------------------------------------------------------------------
    |
    | Setiap commit perbaikan bug / fitur baru / update fitur dicatat ke tabel
    | change_logs (otomatis lewat git post-commit hook) dan bisa dilihat di
    | halaman Change Log.
    |
    */

    'enabled' => (bool) env('CHANGELOG_ENABLED', true),

    // Nama sistem yang disimpan di kolom system_name.
    // Kosong = otomatis dari URL konfigurasi, remote origin, lalu nama folder.
    'system_name' => env('CHANGELOG_SYSTEM_NAME'),

    // Sinkronisasi opsional dari branch remote melalui HTTPS dan PAT.
    'git' => [
        'url' => env('CHANGELOG_GIT_URL'),
        'username' => env('CHANGELOG_GIT_USERNAME', 'oauth2'),
        'token' => env('CHANGELOG_GIT_TOKEN'),
        'branch' => env('CHANGELOG_GIT_BRANCH', 'main'),
        'ssl_verify' => env('CHANGELOG_GIT_SSL_VERIFY', true),
    ],

    // Koneksi & nama tabel (null = koneksi default).
    'connection' => env('CHANGELOG_DB_CONNECTION'),
    'table' => 'change_logs',

    /*
    |--------------------------------------------------------------------------
    | Halaman Change Log
    |--------------------------------------------------------------------------
    |
    | Halaman berdiri sendiri (layout milik package), tidak bergantung pada
    | tema aplikasi. Akses dibatasi lewat Changelog::auth(...) — lihat README.
    |
    */

    'route' => [
        'enabled' => true,
        'path' => env('CHANGELOG_PATH', 'changelog'),
        'middleware' => ['web'],
        'name' => 'changelog.',
    ],

    'title' => env('CHANGELOG_TITLE', 'Change Log'),

    // Link "Kembali ke aplikasi" di header (null = disembunyikan).
    'back_url' => env('CHANGELOG_BACK_URL'),

    'per_page' => 25,

    'type_labels' => [
        'fix' => 'Perbaikan Bug',
        'feature' => 'Fitur Baru',
        'update' => 'Update Fitur',
    ],

    'type_colors' => [
        'fix' => '#dc2626',
        'feature' => '#16a34a',
        'update' => '#2563eb',
    ],

    'source_labels' => [
        'manual' => 'Manual',
        'agent' => 'Agent',
    ],

    /*
    |--------------------------------------------------------------------------
    | Klasifikasi commit
    |--------------------------------------------------------------------------
    |
    | Kata pertama pesan commit menentukan tipe. Commit yang tidak cocok dengan
    | pola mana pun, atau cocok dengan skip_pattern, tidak dicatat.
    |
    */

    'type_patterns' => [
        'fix' => '/^(fix|fixed|fixes|fixing|bugfix|hotfix|bug|perbaikan|perbaiki|memperbaiki)\b/i',
        'feature' => '/^(feat|feature|fitur|add|added|adding|tambah|tambahkan|menambahkan|penambahan|new|buat|membuat|create)\b/i',
        'update' => '/^(update|updated|upgrade|improve|improvement|refactor|perf|enhance|change|ubah|mengubah|perubahan|optimasi)\b/i',
    ],

    'skip_pattern' => '/^(merge|revert|wip|chore|docs|style|test)\b/i',

    // Commit dianggap dikerjakan agent bila pesannya cocok dengan pola ini.
    'agent_pattern' => '/(co-authored-by:\s*claude|generated with \[claude code\])/i',

    // Commit yang HANYA mengubah file-file ini tidak dicatat.
    'ignore_paths' => [
        '.gitlab-ci.yml',
        '*.md',
        '.github/*',
        '.claude/*',
    ],

];
