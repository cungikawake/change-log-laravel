<?php

namespace SpbeBali\Changelog\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class InstallHookCommand extends Command
{
    protected $signature = 'changelog:install-hook {--uninstall : Hapus hook}';

    protected $description = 'Pasang git post-commit hook agar setiap commit otomatis dicatat ke change_logs';

    protected const BEGIN = '# >>> changelog >>>';

    protected const END = '# <<< changelog <<<';

    public function handle(): int
    {
        $process = new Process(['git', 'rev-parse', '--git-path', 'hooks'], base_path());
        $process->run();
        $hooksDir = trim($process->getOutput());

        if (! $process->isSuccessful() || $hooksDir === '') {
            $this->error('Folder .git tidak ditemukan. Di server/container, .git memang tidak ikut di-deploy (.dockerignore). Jalankan perintah ini di mesin developer atau di job GitLab CI.');

            return self::FAILURE;
        }

        $hooksDir = str_starts_with($hooksDir, '/') ? $hooksDir : base_path($hooksDir);
        File::ensureDirectoryExists($hooksDir);

        $hook = $hooksDir.'/post-commit';
        $current = File::exists($hook) ? File::get($hook) : '';

        // Buang blok lama (jika ada) supaya instalasi ulang tetap bersih.
        $current = preg_replace('/\n?'.preg_quote(self::BEGIN, '/').'.*?'.preg_quote(self::END, '/').'\n?/s', "\n", $current);

        if ($this->option('uninstall')) {
            if (trim(preg_replace('/^#!.*$/m', '', $current)) === '') {
                File::delete($hook);
            } else {
                File::put($hook, $current);
            }
            $this->info('Hook changelog dihapus dari '.$hook);

            return self::SUCCESS;
        }

        if (trim($current) === '') {
            $current = "#!/bin/sh\n";
        }

        File::put($hook, rtrim($current)."\n\n".$this->block()."\n");
        chmod($hook, 0755);

        $this->info('Hook terpasang: '.$hook);
        $this->line('PHP  : dicari otomatis saat commit (fallback: '.PHP_BINARY.')');
        $this->line('Log  : storage/logs/changelog-hook.log');

        return self::SUCCESS;
    }

    /**
     * PHP dicari saat hook jalan karena hook bisa dipicu dari VS Code, terminal,
     * atau container yang PATH-nya berbeda. Versi minimal mengikuti PHP yang
     * dipakai saat instalasi.
     */
    protected function block(): string
    {
        $php = escapeshellarg(PHP_BINARY);
        $minVersion = PHP_MAJOR_VERSION * 10000 + PHP_MINOR_VERSION * 100;

        return <<<SH
        {$this->marker('begin')}
        # Dipasang oleh: php artisan changelog:install-hook
        GIT_DIR_PATH=\$(git rev-parse --git-dir)
        if [ -d "\$GIT_DIR_PATH/rebase-merge" ] || [ -d "\$GIT_DIR_PATH/rebase-apply" ]; then
          : # lewati saat rebase
        else
          ROOT=\$(git rev-parse --show-toplevel)
          HASH=\$(git rev-parse HEAD)
          LOG="\$ROOT/storage/logs/changelog-hook.log"
          CHANGELOG_PHP=""
          HERD="\$HOME/Library/Application Support/Herd/bin"
          for P in "\${CHANGELOG_PHP_BIN:-}" {$php} "\$HERD/php84" "\$HERD/php83" "\$HERD/php" "\$(command -v php84 2>/dev/null)" "\$(command -v php 2>/dev/null)" /usr/local/bin/php /opt/homebrew/bin/php /usr/bin/php; do
            if [ -n "\$P" ] && [ -x "\$P" ] && "\$P" -r 'exit(PHP_VERSION_ID >= {$minVersion} ? 0 : 1);' 2>/dev/null; then
              CHANGELOG_PHP="\$P"; break
            fi
          done
          if [ -z "\$CHANGELOG_PHP" ]; then
            echo "[\$(date '+%F %T')] \$HASH: PHP yang sesuai tidak ditemukan, set CHANGELOG_PHP_BIN" >> "\$LOG"
          else
            ( cd "\$ROOT" && nohup "\$CHANGELOG_PHP" artisan changelog:record --commit="\$HASH" >> "\$LOG" 2>&1 & )
          fi
        fi
        {$this->marker('end')}
        SH;
    }

    protected function marker(string $which): string
    {
        return $which === 'begin' ? self::BEGIN : self::END;
    }
}
