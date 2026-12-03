# spbe-bali/laravel-changelog

Package ini mencatat setiap commit perbaikan bug, fitur baru, dan update fitur ke tabel `change_logs`. Package juga menyediakan halaman **Change Log** untuk melihat riwayat perubahan sistem.

- Commit tercatat otomatis lewat git `post-commit` hook.
- Opsional: sinkronisasi commit dari branch Git remote melalui HTTPS dan personal access token (PAT).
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
| `CHANGELOG_SYSTEM_NAME` | nama repo Git | Nama sistem di setiap entri. Default dari URL konfigurasi, remote origin, lalu nama folder |
| `CHANGELOG_PATH` | `changelog` | URL halaman |
| `CHANGELOG_TITLE` | `Change Log` | Judul halaman |
| `CHANGELOG_BACK_URL` | – | Link "Kembali ke aplikasi" di header |
| `CHANGELOG_DB_CONNECTION` | koneksi default | Koneksi database untuk tabel |
| `CHANGELOG_PHP_BIN` | otomatis | PHP yang dipakai hook; isi bila deteksi otomatis gagal |
| `CHANGELOG_GIT_URL` | – | URL HTTPS repository remote; mengaktifkan sinkronisasi terjadwal |
| `CHANGELOG_GIT_USERNAME` | `oauth2` | Username autentikasi Git |
| `CHANGELOG_GIT_TOKEN` | – | PAT dengan izin baca repository |
| `CHANGELOG_GIT_BRANCH` | `main` | Branch remote yang disinkronkan |
| `CHANGELOG_GIT_SSL_VERIFY` | `true` | Verifikasi sertifikat HTTPS; tetap gunakan `true` kecuali diperlukan untuk pengujian |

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
php artisan changelog:sync                            # sinkronkan branch remote sekarang
```

Aman dijalankan berulang. Commit yang sudah tercatat tidak diduplikasi.

## Sinkronisasi remote dengan PAT

Alternatif untuk hook lokal, atur misalnya:

```dotenv
CHANGELOG_SYSTEM_NAME=sipay
CHANGELOG_GIT_URL=https://gitlab.example.com/group/project.git
CHANGELOG_GIT_USERNAME=oauth2
CHANGELOG_GIT_TOKEN=isi-token-baca-repository
CHANGELOG_GIT_BRANCH=develop
CHANGELOG_GIT_SSL_VERIFY=true
```

Git dan akses HTTPS ke repository harus tersedia di server. Gunakan PAT GitLab
dengan izin `read_repository`; simpan token hanya dalam environment atau secret
manager, jangan di-commit atau dimasukkan ke URL. Gunakan URL repository HTTPS
yang langsung, tanpa redirect. Jika config sudah dipublish,
publish ulang atau tambahkan pengaturan `git` dari config package, lalu perbarui
config cache aplikasi.

Saat URL diisi dan changelog aktif, package mendaftarkan `changelog:sync` setiap
menit ke scheduler Laravel. Pastikan server menjalankan `php artisan schedule:run`
setiap menit (atau `schedule:work` untuk pengembangan). Log sinkronisasi ada di
`storage/logs/changelog-sync.log`. Tanpa scheduler yang berjalan tidak ada
sinkronisasi otomatis.

Sinkronisasi pertama membaca seluruh riwayat branch; setiap sinkronisasi
berikutnya membaca ulang riwayat dan tidak menduplikasi commit yang sudah ada.
Merge commit sendiri tetap dilewati, sedangkan commit yang masuk melalui merge
dicatat sesuai aturan klasifikasi biasa. Squash commit hanya dicatat jika pesan
commit hasil squash cocok dengan aturan tersebut. Cache repository bare tanpa
kredensial disimpan di `storage/app/changelog/git`; pastikan direktori storage
dapat ditulis. Mengubah URL atau branch membuat cache terpisah.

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
