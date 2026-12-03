<?php

namespace SpbeBali\Changelog;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

class Changelog
{
    /**
     * Callback yang menentukan siapa yang boleh membuka halaman Change Log.
     */
    protected static ?Closure $authUsing = null;

    protected static ?string $systemName = null;

    /**
     * Nama sistem: CHANGELOG_SYSTEM_NAME → URL konfigurasi → remote origin → nama folder.
     * Nama repo dipakai supaya hasilnya sama saat dijalankan dari host maupun
     * dari dalam container (yang foldernya biasanya /var/www/html).
     */
    public static function systemName(): string
    {
        if ($configured = config('changelog.system_name')) {
            return $configured;
        }

        if ($url = config('changelog.git.url')) {
            $path = parse_url($url, PHP_URL_PATH);
            if (is_string($path) && $path !== '') {
                return basename($path, '.git');
            }
        }

        if (static::$systemName === null) {
            $process = new Process(['git', 'config', '--get', 'remote.origin.url'], base_path());
            $process->run();
            $url = trim($process->getOutput());

            static::$systemName = $process->isSuccessful() && $url !== ''
                ? basename(str_replace(':', '/', $url), '.git')
                : basename(base_path());
        }

        return static::$systemName;
    }

    /**
     * Contoh (di AppServiceProvider::boot):
     *   Changelog::auth(fn ($request) => session('defaultRole') === 'super_admin');
     */
    public static function auth(Closure $callback): void
    {
        static::$authUsing = $callback;
    }

    public static function check(Request $request): bool
    {
        if (static::$authUsing) {
            return (bool) call_user_func(static::$authUsing, $request);
        }

        // Default: hanya terbuka di environment local.
        return app()->environment('local');
    }
}
