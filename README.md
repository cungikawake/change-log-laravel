# spbe-bali/laravel-changelog

Package ini mencatat setiap commit perbaikan bug, fitur baru, dan update fitur ke tabel `change_logs`. Package juga menyediakan halaman **Change Log** untuk melihat riwayat perubahan sistem.

- Commit tercatat otomatis lewat git `post-commit` hook.
- Setiap entri ditandai **Manual** atau **Agent**. Commit dianggap Agent bila pesannya mengandung `Co-Authored-By: Claude`.
- Halamannya berdiri sendiri: punya layout sendiri, tanpa tema aplikasi, jQuery, DataTables, atau CDN.
- Mendukung Laravel 9 sampai 12 dengan PHP 8.0 ke atas.

## Instalasi

```bash
composer config repositories.changelog vcs git@gitlab.baliprov.dev:spbe-bali/laravel-changelog.git
composer require spbe-bali/laravel-changelog
php artisan migrate
php artisan changelog:install-hook
```

Migrasi tidak membuat tabel baru bila `change_logs` sudah ada, jadi aman untuk sistem yang sudah punya tabel itu.

## Akses halaman

Halaman tersedia di `/changelog`. Secara default halaman **hanya terbuka di environment `local`**. Atur siapa yang boleh membukanya di `AppServiceProvider::boot()`:

```php
use SpbeBali\Changelog\Changelog;

public function boot(): void
{
    // Contoh untuk aplikasi SSO yang menyimpan role di session:
    Changelog::auth(fn ($request) => session('defaultRole') === 'super_admin');

    // Atau untuk aplikasi yang memakai Laravel auth:
    // Changelog::auth(fn ($request) => $request->user()?->is_admin);
}
```

Tambahkan middleware login aplikasi di `config/changelog.php` (publish dulu, lihat bagian Konfigurasi):

```php
'route' => [
    'path' => 'changelog',
    'middleware' => ['web', 'SSOBrokerMiddleware'], // atau ['web', 'auth']
],
```

Link menu ditambahkan manual di sidebar aplikasi:

```blade
<a href="{{ route('changelog.index') }}">Change Log</a>
```

## Konfigurasi (.env)

| Variabel | Default | Keterangan |
|---|---|---|
| `CHANGELOG_ENABLED` | `true` | Menyalakan atau mematikan pencatatan |
| `CHANGELOG_SYSTEM_NAME` | nama repo git (remote origin) | Nama sistem di setiap entri. Default dari nama repo, jadi hasilnya sama di host maupun di dalam container |
| `CHANGELOG_PATH` | `changelog` | URL halaman |
| `CHANGELOG_TITLE` | `Change Log` | Judul halaman |
| `CHANGELOG_BACK_URL` | – | Link "Kembali ke aplikasi" di header |
| `CHANGELOG_DB_CONNECTION` | koneksi default | Koneksi database untuk tabel |
| `CHANGELOG_PHP_BIN` | otomatis | PHP yang dipakai hook; isi bila deteksi otomatis gagal |

Publish config atau view bila ingin mengubahnya:

```bash
php artisan vendor:publish --tag=changelog-config
php artisan vendor:publish --tag=changelog-views   # → resources/views/vendor/changelog
```

## Perintah

```bash
php artisan changelog:record                          # commit terakhir (HEAD)
php artisan changelog:record --commit=abc1234         # commit tertentu
php artisan changelog:record --range=HEAD~30..HEAD    # 30 commit terakhir
php artisan changelog:record --range=HEAD             # seluruh riwayat branch aktif
php artisan changelog:install-hook                    # pasang pencatatan otomatis
php artisan changelog:install-hook --uninstall        # copot hook
```

Aman dijalankan berulang. Commit yang sudah tercatat tidak diduplikasi.

## Menulis pesan commit

Kata pertama pesan commit menentukan tipe:

| Awalan | Tipe |
|---|---|
| `fix`, `bugfix`, `hotfix`, `perbaikan` | Perbaikan Bug |
| `feat`, `add`, `tambah`, `fitur`, `buat` | Fitur Baru |
| `update`, `refactor`, `improve`, `ubah` | Update Fitur |

Commit berikut dilewati: merge, pesan berawalan `wip`/`chore`/`docs`/`test`, dan commit yang hanya mengubah `.gitlab-ci.yml` atau `*.md`.

Baris pertama menjadi **judul**. Baris ke-3 dan seterusnya, setelah satu baris kosong, menjadi **deskripsi**:

```
fix: status merchant tidak berubah setelah verifikasi

Kolom is_verified tidak ikut di-update di MerchantPosController@verify.
```

Log hook ada di `storage/logs/changelog-hook.log`.
