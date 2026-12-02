@extends('changelog::layout')

@section('title', config('changelog.title'))

@push('styles')
<style>
    .cl-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .cl-stats .cl-card + .cl-card { margin-top: 0; }
    .cl-stat { padding: 16px 18px; display: flex; flex-direction: column; gap: 4px; border-left: 3px solid var(--cl-stat-color); }
    .cl-stat-label { color: var(--cl-muted); font-size: 13px; }
    .cl-stat-value { font-size: 26px; font-weight: 650; font-variant-numeric: tabular-nums; line-height: 1.2; }
    .cl-title-cell { min-width: 260px; max-width: 520px; }
    .cl-title-cell a { color: var(--cl-text); font-weight: 550; }
    .cl-title-cell .cl-desc { color: var(--cl-muted); font-size: 13px; margin-top: 2px; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .cl-badges { display: flex; gap: 6px; flex-wrap: wrap; }
    .cl-empty { padding: 48px 18px; text-align: center; color: var(--cl-muted); }
    .cl-empty code { background: var(--cl-surface-2); border: 1px solid var(--cl-border); padding: 2px 6px; border-radius: 6px; color: var(--cl-text); }
    .cl-pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 18px; border-top: 1px solid var(--cl-border); }
    .cl-pages { display: flex; gap: 4px; flex-wrap: wrap; }
    .cl-page { min-width: 32px; height: 32px; padding: 0 8px; display: inline-grid; place-items: center; border: 1px solid var(--cl-border); border-radius: 7px; color: var(--cl-text); font-variant-numeric: tabular-nums; }
    .cl-page:hover { background: var(--cl-surface-2); text-decoration: none; }
    .cl-page.is-active { background: var(--cl-accent); border-color: var(--cl-accent); color: var(--cl-accent-text); }
    .cl-page.is-disabled { color: var(--cl-muted); opacity: .6; }
    .cl-form-actions { display: flex; gap: 8px; }
    @media (max-width: 860px) { .cl-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endpush

@section('content')
@php
    $labels = config('changelog.type_labels');
    $colors = config('changelog.type_colors');
    $stats = [
        ['label' => $labels['fix'] ?? 'Perbaikan Bug', 'value' => $counts['fix'] ?? 0, 'color' => $colors['fix'] ?? '#dc2626'],
        ['label' => $labels['feature'] ?? 'Fitur Baru', 'value' => $counts['feature'] ?? 0, 'color' => $colors['feature'] ?? '#16a34a'],
        ['label' => $labels['update'] ?? 'Update Fitur', 'value' => $counts['update'] ?? 0, 'color' => $colors['update'] ?? '#2563eb'],
        ['label' => 'Dikerjakan Agent', 'value' => $agentCount, 'color' => '#9333ea'],
    ];
    $hasFilter = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $routeName = config('changelog.route.name', 'changelog.');
@endphp

<div class="cl-page-head">
    <div>
        <h1 class="cl-page-title">Riwayat Perubahan</h1>
        <p class="cl-page-sub">{{ number_format($total) }} perubahan tercatat dari commit sistem {{ \SpbeBali\Changelog\Changelog::systemName() }}</p>
    </div>
</div>

<div class="cl-stats">
    @foreach($stats as $stat)
        <div class="cl-card cl-stat" style="--cl-stat-color: {{ $stat['color'] }};">
            <span class="cl-stat-label">{{ $stat['label'] }}</span>
            <span class="cl-stat-value">{{ number_format($stat['value']) }}</span>
        </div>
    @endforeach
</div>

<div class="cl-card">
    <div class="cl-card-body">
        <form method="GET" action="{{ route($routeName.'index') }}" class="cl-form-grid">
            <div class="cl-field">
                <label for="type">Tipe</label>
                <select class="cl-input" id="type" name="type">
                    <option value="">Semua</option>
                    @foreach($labels as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cl-field">
                <label for="source">Sumber</label>
                <select class="cl-input" id="source" name="source">
                    <option value="">Semua</option>
                    @foreach(config('changelog.source_labels') as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['source'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cl-field">
                <label for="author">Developer</label>
                <select class="cl-input" id="author" name="author">
                    <option value="">Semua</option>
                    @foreach($developers as $developer)
                        <option value="{{ $developer }}" @selected(($filters['author'] ?? '') === $developer)>{{ $developer }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cl-field">
                <label for="from">Dari tanggal</label>
                <input class="cl-input" type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="cl-field">
                <label for="to">Sampai tanggal</label>
                <input class="cl-input" type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="cl-field">
                <label for="q">Kata kunci</label>
                <input class="cl-input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Judul, deskripsi, hash">
            </div>
            <div class="cl-form-actions">
                <button type="submit" class="cl-btn">Terapkan filter</button>
                @if($hasFilter)
                    <a class="cl-btn cl-btn-ghost" href="{{ route($routeName.'index') }}">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="cl-card">
    @if($logs->isEmpty())
        <div class="cl-empty">
            @if($hasFilter)
                Tidak ada perubahan yang cocok dengan filter.
            @else
                Belum ada perubahan tercatat.<br>
                Isi dari riwayat commit dengan <code>php artisan changelog:record --range=HEAD</code>
            @endif
        </div>
    @else
        <div class="cl-table-wrap">
            <table class="cl-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Tipe</th>
                        <th>Perubahan</th>
                        <th>Developer</th>
                        <th>Branch</th>
                        <th>Commit</th>
                        <th class="cl-num">File</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td class="cl-nowrap">
                                {{ $log->committed_at?->format('d M Y') ?? '-' }}
                                <div class="cl-muted">{{ $log->committed_at?->format('H:i') }}</div>
                            </td>
                            <td><div class="cl-badges">@include('changelog::partials.badges', ['log' => $log])</div></td>
                            <td class="cl-title-cell">
                                <a href="{{ route($routeName.'show', $log->id) }}">{{ $log->title }}</a>
                                @if($log->description)
                                    <div class="cl-desc">{{ $log->description }}</div>
                                @endif
                            </td>
                            <td class="cl-nowrap">{{ $log->author_name ?? '-' }}</td>
                            <td class="cl-nowrap cl-mono">{{ $log->branch ?? '-' }}</td>
                            <td class="cl-nowrap"><code>{{ $log->shortHash() ?? '-' }}</code></td>
                            <td class="cl-num cl-nowrap">
                                {{ $log->filesCount() }}
                                <div class="cl-mono"><span class="cl-plus">+{{ $log->insertions }}</span> <span class="cl-minus">−{{ $log->deletions }}</span></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links('changelog::partials.pagination') }}
    @endif
</div>
@endsection
