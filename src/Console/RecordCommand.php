<?php

namespace SpbeBali\Changelog\Console;

use Illuminate\Console\Command;
use SpbeBali\Changelog\Models\ChangeLog;
use SpbeBali\Changelog\Services\CommitParser;
use Throwable;

class RecordCommand extends Command
{
    protected $signature = 'changelog:record
        {--commit=HEAD : Commit yang dicatat}
        {--range= : Catat banyak commit sekaligus, mis. "main..HEAD", "HEAD~30..HEAD", atau "HEAD" (semua)}
        {--repository= : Folder repository Git (default: folder aplikasi)}
        {--quiet-existing : Jangan tampilkan commit yang dilewati atau sudah tercatat}';

    protected $description = 'Catat commit perbaikan bug / fitur baru / update fitur ke tabel change_logs';

    public function handle(CommitParser $parser): int
    {
        if (! config('changelog.enabled')) {
            $this->line('Changelog dinonaktifkan (CHANGELOG_ENABLED=false).');

            return self::SUCCESS;
        }

        $repository = $this->option('repository') ?: base_path();
        $args = ['git'];
        if (is_file($repository.'/HEAD') && is_dir($repository.'/objects')) {
            $args[] = '--git-dir=.';
        }
        $git = new \Symfony\Component\Process\Process(array_merge($args, ['rev-parse', '--git-dir']), $repository);
        $git->run();
        if (! $git->isSuccessful()) {
            $this->error('Folder .git tidak ditemukan. Di server/container, .git memang tidak ikut di-deploy (.dockerignore). Jalankan perintah ini di mesin developer atau di job GitLab CI.');

            return self::FAILURE;
        }

        if ($this->option('repository')) {
            $parser = new CommitParser($repository);
        }

        $refs = $this->option('range')
            ? $parser->revList($this->option('range'))
            : [$this->option('commit')];

        $system = \SpbeBali\Changelog\Changelog::systemName();
        $failed = 0;

        foreach ($refs as $ref) {
            try {
                $result = $parser->parse($ref);

                if ($result['data'] === null) {
                    if (! $this->option('quiet-existing')) {
                        $this->line('<comment>skip</comment> '.substr($ref, 0, 8)." — {$result['skip']}");
                    }
                    continue;
                }

                $data = $result['data'];
                $log = ChangeLog::firstOrCreate(
                    ['system_name' => $system, 'commit_hash' => $data['commit_hash']],
                    $data
                );

                if ($this->option('quiet-existing') && ! $log->wasRecentlyCreated) {
                    continue;
                }

                $this->info(sprintf(
                    '[%s/%s] %s %s (%s)',
                    $log->typeLabel(),
                    $log->sourceLabel(),
                    $log->shortHash(),
                    $log->title,
                    $log->wasRecentlyCreated ? 'baru' : 'sudah ada'
                ));
            } catch (Throwable $e) {
                $this->error(substr($ref, 0, 8).": {$e->getMessage()}");
                $failed++;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
