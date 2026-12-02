<?php

namespace SpbeBali\Changelog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ChangeLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'files' => 'array',
        'committed_at' => 'datetime',
        'insertions' => 'integer',
        'deletions' => 'integer',
    ];

    public function getTable()
    {
        return config('changelog.table', 'change_logs');
    }

    public function getConnectionName()
    {
        return config('changelog.connection') ?: parent::getConnectionName();
    }

    public function scopeForCurrentSystem(Builder $query): Builder
    {
        return $query->where('system_name', \SpbeBali\Changelog\Changelog::systemName());
    }

    public function typeLabel(): string
    {
        return config("changelog.type_labels.{$this->type}", (string) $this->type);
    }

    public function typeColor(): string
    {
        return config("changelog.type_colors.{$this->type}", '#64748b');
    }

    public function sourceLabel(): string
    {
        return config("changelog.source_labels.{$this->source}", (string) $this->source);
    }

    public function isAgent(): bool
    {
        return $this->source === 'agent';
    }

    public function shortHash(): ?string
    {
        return $this->commit_hash ? substr($this->commit_hash, 0, 8) : null;
    }

    public function filesCount(): int
    {
        return count($this->files ?? []);
    }
}
