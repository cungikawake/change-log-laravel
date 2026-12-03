<?php

namespace SpbeBali\Changelog\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Membaca commit git dan mengklasifikasikannya menjadi
 * fix (perbaikan bug), feature (fitur baru), atau update (update fitur).
 */
class CommitParser
{
    protected const TRAILER = '/^(co-authored-by|signed-off-by|reviewed-by):.*$/im';

    public function __construct(protected ?string $workingDir = null)
    {
        $this->workingDir = $workingDir ?: base_path();
    }

    /**
     * @return array{data: ?array, skip: ?string}
     */
    public function parse(string $ref): array
    {
        $meta = $this->git(['show', '-s', '--format=%H%x1f%an%x1f%ae%x1f%aI%x1f%P%x1f%s%x1f%b', $ref]);
        $parts = explode("\x1f", rtrim($meta, "\n"), 7);

        if (count($parts) < 7) {
            throw new RuntimeException("Tidak bisa membaca commit {$ref}");
        }

        [$hash, $name, $email, $date, $parents, $subject, $body] = $parts;

        if (count(array_filter(explode(' ', trim($parents)))) > 1) {
            return ['data' => null, 'skip' => 'merge commit'];
        }

        $type = $this->classify($subject);
        if ($type === null) {
            return ['data' => null, 'skip' => "bukan fix/fitur/update: \"{$subject}\""];
        }

        [$files, $insertions, $deletions] = $this->numstat($hash);

        if ($files && $this->onlyIgnoredFiles($files)) {
            return ['data' => null, 'skip' => 'hanya mengubah file yang diabaikan (ignore_paths)'];
        }

        $agentPattern = config('changelog.agent_pattern');

        return ['data' => [
            'commit_hash' => $hash,
            'type' => $type,
            'source' => ($agentPattern && preg_match($agentPattern, $body)) ? 'agent' : 'manual',
            'title' => Str::limit(trim($subject), 250, ''),
            'description' => $this->cleanBody($body) ?: null,
            'branch' => $this->branchOf($hash),
            'author_name' => $name,
            'author_email' => $email,
            'files' => $files,
            'insertions' => $insertions,
            'deletions' => $deletions,
            'committed_at' => Carbon::parse($date)->timezone(config('app.timezone')),
        ], 'skip' => null];
    }

    public function classify(string $subject): ?string
    {
        $subject = trim($subject);
        $skip = config('changelog.skip_pattern');

        if ($skip && preg_match($skip, $subject)) {
            return null;
        }

        foreach ((array) config('changelog.type_patterns', []) as $type => $pattern) {
            if (preg_match($pattern, $subject)) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Daftar hash dalam range (urut lama -> baru), mis. "main..HEAD" atau "HEAD~20..HEAD".
     */
    public function revList(string $range): array
    {
        $out = trim($this->git(['rev-list', '--reverse', '--no-merges', $range]));

        return $out === '' ? [] : explode("\n", $out);
    }

    protected function numstat(string $hash): array
    {
        $files = [];
        $ins = $del = 0;

        foreach (explode("\n", trim($this->git(['show', '--numstat', '--format=', $hash]))) as $line) {
            if ($line === '' || substr_count($line, "\t") < 2) {
                continue;
            }
            [$a, $d, $path] = explode("\t", $line, 3);
            $a = is_numeric($a) ? (int) $a : 0;
            $d = is_numeric($d) ? (int) $d : 0;
            $files[] = ['path' => $path, 'insertions' => $a, 'deletions' => $d];
            $ins += $a;
            $del += $d;
        }

        return [$files, $ins, $del];
    }

    protected function onlyIgnoredFiles(array $files): bool
    {
        $patterns = (array) config('changelog.ignore_paths', []);

        foreach ($files as $file) {
            if (! Str::is($patterns, $file['path'])) {
                return false;
            }
        }

        return true;
    }

    protected function branchOf(string $hash): ?string
    {
        $name = trim($this->git(['name-rev', '--name-only', '--refs=refs/heads/*', $hash], false));
        $name = preg_replace('/[~^].*$/', '', $name);

        return ($name === '' || $name === 'undefined') ? null : $name;
    }

    protected function cleanBody(string $body): string
    {
        $body = preg_replace(self::TRAILER, '', $body);
        $body = preg_replace('/^.*generated with \[claude code\].*$/im', '', $body);

        return trim(preg_replace("/\n{3,}/", "\n\n", $body));
    }

    protected function git(array $args, bool $throw = true): string
    {
        $git = ['git'];
        if (is_file($this->workingDir.'/HEAD') && is_dir($this->workingDir.'/objects')) {
            $git[] = '--git-dir=.';
        }
        $process = new Process(array_merge($git, $args), $this->workingDir);
        $process->run();

        if ($throw && ! $process->isSuccessful()) {
            throw new RuntimeException('git '.implode(' ', $args).' gagal: '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }
}
