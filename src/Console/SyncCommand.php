<?php

namespace SpbeBali\Changelog\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class SyncCommand extends Command
{
    protected $signature = 'changelog:sync';

    protected $description = 'Sinkronkan commit branch Git remote ke tabel change_logs';

    public function handle(): int
    {
        if (! config('changelog.enabled')) {
            $this->line('Changelog dinonaktifkan (CHANGELOG_ENABLED=false).');

            return self::SUCCESS;
        }

        $url = config('changelog.git.url');
        $username = config('changelog.git.username');
        $token = config('changelog.git.token');
        $branch = config('changelog.git.branch');

        $parts = is_string($url) ? parse_url($url) : false;
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host']) || empty($parts['path'])
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            $this->error('CHANGELOG_GIT_URL harus berupa URL HTTPS repository tanpa kredensial, query, atau fragment.');

            return self::FAILURE;
        }

        if (! is_string($username) || $username === '' || ! is_string($token) || $token === ''
            || strpbrk($username, "\r\n") !== false || strpbrk($token, "\r\n") !== false) {
            $this->error('CHANGELOG_GIT_USERNAME dan CHANGELOG_GIT_TOKEN harus diisi tanpa karakter baris baru.');

            return self::FAILURE;
        }

        if (! is_string($branch) || $branch === '') {
            $this->error('CHANGELOG_GIT_BRANCH harus diisi.');

            return self::FAILURE;
        }

        $check = new Process(['git', 'check-ref-format', 'refs/heads/'.$branch]);
        $check->run();
        if (! $check->isSuccessful()) {
            $this->error('CHANGELOG_GIT_BRANCH bukan nama branch yang valid.');

            return self::FAILURE;
        }

        $directory = storage_path('app/changelog/git/'.hash('sha256', $url."\0".$branch));
        File::ensureDirectoryExists($directory, 0700, true);

        $init = new Process(['git', 'init', '--bare', '--quiet', $directory]);
        $init->run();
        if (! $init->isSuccessful()) {
            $this->error('Gagal menyiapkan repository cache Git: '.trim($init->getErrorOutput()));

            return self::FAILURE;
        }

        // Kredensial hanya diberikan ke credential helper melalui environment, bukan URL atau argumen.
        $helper = '!f() { if test "$1" = get; then printf "username=%s\\npassword=%s\\n" "$CHANGELOG_GIT_AUTH_USER" "$CHANGELOG_GIT_AUTH_TOKEN"; fi; }; f';
        $fetch = new Process([
            'git', '--git-dir=.', '-c', 'credential.helper=', '-c', 'credential.helper='.$helper,
            '-c', 'http.sslVerify='.(config('changelog.git.ssl_verify') ? 'true' : 'false'),
            '-c', 'http.followRedirects=false',
            'fetch', '--quiet', '--no-tags', '--force', $url,
            '+refs/heads/'.$branch.':refs/heads/'.$branch,
        ], $directory, [
            'CHANGELOG_GIT_AUTH_USER' => $username,
            'CHANGELOG_GIT_AUTH_TOKEN' => $token,
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_ASKPASS' => 'false',
            'GIT_SSL_NO_VERIFY' => false,
        ], null, 300);
        $fetch->run();

        if (! $fetch->isSuccessful()) {
            $this->error('Gagal mengambil branch remote (exit '.$fetch->getExitCode().'). Periksa URL, branch, izin token, koneksi, dan sertifikat TLS.');

            return self::FAILURE;
        }

        return $this->call('changelog:record', [
            '--repository' => $directory,
            '--range' => 'refs/heads/'.$branch,
            '--quiet-existing' => true,
        ]);
    }
}
