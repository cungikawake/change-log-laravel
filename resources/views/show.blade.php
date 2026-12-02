@extends('changelog::layout')

@section('title', $log->title)

@push('styles')
<style>
    .cl-back { display: inline-flex; align-items: center; gap: 4px; color: var(--cl-muted); margin-bottom: 12px; }
    .cl-badges { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 10px; }
    .cl-meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px 24px; margin: 0; }
    .cl-meta dt { font-size: 12px; font-weight: 600; color: var(--cl-muted); margin-bottom: 2px; }
    .cl-meta dd { margin: 0; word-break: break-word; }
    .cl-desc { white-space: pre-wrap; margin: 0; font: inherit; line-height: 1.65; }
    .cl-bar { display: inline-flex; width: 80px; height: 6px; border-radius: 3px; overflow: hidden; background: var(--cl-surface-2); vertical-align: middle; }
    .cl-bar span:first-child { background: var(--cl-plus); }
    .cl-bar span:last-child { background: var(--cl-minus); }
    .cl-path { word-break: break-all; }
    @media (max-width: 860px) { .cl-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) { .cl-meta { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
@php
    $routeName = config('changelog.route.name', 'changelog.');
    $files = $log->files ?? [];
@endphp

<a class="cl-back" href="{{ url()->previous() !== url()->current() ? url()->previous() : route($routeName.'index') }}">&larr; Kembali ke daftar</a>

<div class="cl-page-head">
    <div>
        <h1 class="cl-page-title">{{ $log->title }}</h1>
        <div class="cl-badges">@include('changelog::partials.badges', ['log' => $log])</div>
    </div>
</div>

<div class="cl-card">
    <div class="cl-card-body">
        <dl class="cl-meta">
            <div><dt>Tanggal commit</dt><dd>{{ $log->committed_at?->format('d M Y H:i') ?? '-' }}</dd></div>
            <div><dt>Developer</dt><dd>{{ $log->author_name ?? '-' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $log->author_email ?? '-' }}</dd></div>
            <div><dt>Branch</dt><dd class="cl-mono">{{ $log->branch ?? '-' }}</dd></div>
            <div><dt>Commit</dt><dd><code>{{ $log->commit_hash ?? '-' }}</code></dd></div>
            <div><dt>Sistem</dt><dd>{{ $log->system_name }}</dd></div>
            <div><dt>Perubahan</dt><dd>{{ count($files) }} file · <span class="cl-plus">+{{ $log->insertions }}</span> <span class="cl-minus">−{{ $log->deletions }}</span></dd></div>
            <div><dt>Dicatat</dt><dd>{{ $log->created_at?->format('d M Y H:i') ?? '-' }}</dd></div>
        </dl>
    </div>
</div>

<div class="cl-card">
    <div class="cl-card-head">Deskripsi</div>
    <div class="cl-card-body">
        @if($log->description)
            <pre class="cl-desc">{{ $log->description }}</pre>
        @else
            <span class="cl-muted">Pesan commit ini tidak punya deskripsi. Deskripsi diambil dari baris ke-3 dan seterusnya pada pesan commit.</span>
        @endif
    </div>
</div>

<div class="cl-card">
    <div class="cl-card-head">
        File diubah
        <span class="cl-muted" style="font-weight:400;">{{ count($files) }} file</span>
    </div>
    @if($files)
        <div class="cl-table-wrap">
            <table class="cl-table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th class="cl-num">Ditambah</th>
                        <th class="cl-num">Dihapus</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($files as $file)
                        @php
                            $sum = max(1, $file['insertions'] + $file['deletions']);
                            $plusPct = round($file['insertions'] / $sum * 100);
                        @endphp
                        <tr>
                            <td class="cl-mono cl-path">{{ $file['path'] }}</td>
                            <td class="cl-num cl-mono cl-plus">+{{ $file['insertions'] }}</td>
                            <td class="cl-num cl-mono cl-minus">−{{ $file['deletions'] }}</td>
                            <td class="cl-nowrap">
                                <span class="cl-bar" aria-hidden="true"><span style="width:{{ $plusPct }}%"></span><span style="width:{{ 100 - $plusPct }}%"></span></span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="cl-card-body cl-muted">Tidak ada data file.</div>
    @endif
</div>
@endsection
