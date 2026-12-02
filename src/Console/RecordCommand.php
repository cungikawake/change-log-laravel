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
        {--range= : Catat banyak commit sekaligus, mis. "main..HEAD", "HEAD~30..HEAD", atau "HEAD" (semua)}';

    protected $description = 'Catat commit perbaikan bug / fitur baru / update fitur ke tabel change_logs';

    public function handle(CommitParser $parser): int
    {
        if (! config('changelog.enabled')) {
            $this->line('Changelog dinonaktifkan (CHANGELOG_ENABLED=false).');

            return self::SUCCESS;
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
                    $this->line('<comment>skip</comment> '.substr($ref, 0, 8)." — {$result['skip']}");
                    continue;
                }

                $data = $result['data'];
                $log = ChangeLog::firstOrCreate(
                    ['system_name' => $system, 'commit_hash' => $data['commit_hash']],
                    $data
                );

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
