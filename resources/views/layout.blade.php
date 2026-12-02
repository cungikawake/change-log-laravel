<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', config('changelog.title')) · {{ \SpbeBali\Changelog\Changelog::systemName() }}</title>
    <style>
        :root {
            --cl-bg: #f6f7f9;
            --cl-surface: #ffffff;
            --cl-surface-2: #f1f3f6;
            --cl-border: #e3e6eb;
            --cl-text: #1b2230;
            --cl-muted: #667085;
            --cl-accent: #2563eb;
            --cl-accent-text: #ffffff;
            --cl-plus: #16a34a;
            --cl-minus: #dc2626;
            --cl-radius: 10px;
            --cl-shadow: 0 1px 2px rgba(16, 24, 40, .05);
            color-scheme: light;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --cl-bg: #0f131a;
                --cl-surface: #161b24;
                --cl-surface-2: #1d2430;
                --cl-border: #2a3341;
                --cl-text: #e6e9ef;
                --cl-muted: #98a2b3;
                --cl-accent: #4f8cff;
                --cl-plus: #3fbf6f;
                --cl-minus: #f06464;
                --cl-shadow: none;
                color-scheme: dark;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--cl-bg);
            color: var(--cl-text);
            font: 14px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--cl-accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        code, .cl-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12.5px; }

        .cl-topbar { background: var(--cl-surface); border-bottom: 1px solid var(--cl-border); }
        .cl-topbar-inner, .cl-main { max-width: 1240px; margin: 0 auto; padding: 0 16px; }
        .cl-topbar-inner { display: flex; align-items: center; justify-content: space-between; gap: 12px; height: 56px; }
        .cl-brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 15px; color: var(--cl-text); }
        .cl-brand:hover { text-decoration: none; }
        .cl-brand-icon { width: 28px; height: 28px; border-radius: 7px; background: var(--cl-accent); color: var(--cl-accent-text); display: grid; place-items: center; }
        .cl-chip { font-size: 12px; font-weight: 500; color: var(--cl-muted); background: var(--cl-surface-2); border: 1px solid var(--cl-border); padding: 2px 8px; border-radius: 999px; }
        .cl-main { padding-top: 24px; padding-bottom: 48px; }

        .cl-page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
        .cl-page-title { font-size: 22px; font-weight: 650; margin: 0; letter-spacing: -.01em; }
        .cl-page-sub { color: var(--cl-muted); margin: 4px 0 0; }

        .cl-card { background: var(--cl-surface); border: 1px solid var(--cl-border); border-radius: var(--cl-radius); box-shadow: var(--cl-shadow); }
        .cl-card + .cl-card { margin-top: 16px; }
        .cl-card-head { padding: 14px 18px; border-bottom: 1px solid var(--cl-border); font-weight: 600; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .cl-card-body { padding: 18px; }

        .cl-btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--cl-accent); background: var(--cl-accent); color: var(--cl-accent-text); font: inherit; font-weight: 500; cursor: pointer; white-space: nowrap; }
        .cl-btn:hover { filter: brightness(1.07); text-decoration: none; }
        .cl-btn-ghost { background: transparent; color: var(--cl-text); border-color: var(--cl-border); }
        .cl-btn-ghost:hover { background: var(--cl-surface-2); filter: none; }

        .cl-badge { display: inline-flex; align-items: center; gap: 5px; padding: 1px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; border: 1px solid; }
        .cl-badge-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .cl-plus { color: var(--cl-plus); }
        .cl-minus { color: var(--cl-minus); }
        .cl-muted { color: var(--cl-muted); }

        .cl-table-wrap { overflow-x: auto; }
        .cl-table { width: 100%; border-collapse: collapse; }
        .cl-table th { text-align: left; font-size: 12px; font-weight: 600; color: var(--cl-muted); text-transform: uppercase; letter-spacing: .04em; padding: 10px 14px; background: var(--cl-surface-2); border-bottom: 1px solid var(--cl-border); white-space: nowrap; }
        .cl-table td { padding: 12px 14px; border-bottom: 1px solid var(--cl-border); vertical-align: top; }
        .cl-table tr:last-child td { border-bottom: 0; }
        .cl-table tbody tr:hover td { background: var(--cl-surface-2); }
        .cl-nowrap { white-space: nowrap; }
        .cl-num { text-align: right; font-variant-numeric: tabular-nums; }

        .cl-form-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; align-items: end; }
        .cl-field label { display: block; font-size: 12px; font-weight: 600; color: var(--cl-muted); margin-bottom: 4px; }
        .cl-input { width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--cl-border); border-radius: 8px; background: var(--cl-surface); color: var(--cl-text); font: inherit; }
        .cl-input:focus { outline: 2px solid color-mix(in srgb, var(--cl-accent) 35%, transparent); border-color: var(--cl-accent); }
        .cl-span-2 { grid-column: span 2; }
        @media (max-width: 960px) { .cl-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 520px) { .cl-form-grid { grid-template-columns: 1fr; } .cl-span-2 { grid-column: auto; } }
    </style>
    @stack('styles')
</head>
<body>
    <header class="cl-topbar">
        <div class="cl-topbar-inner">
            <a class="cl-brand" href="{{ route(config('changelog.route.name', 'changelog.').'index') }}">
                <span class="cl-brand-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 3v6M12 15v6"/></svg>
                </span>
                {{ config('changelog.title') }}
                <span class="cl-chip">{{ \SpbeBali\Changelog\Changelog::systemName() }}</span>
            </a>
            @if(config('changelog.back_url'))
                <a class="cl-btn cl-btn-ghost" href="{{ config('changelog.back_url') }}">&larr; Kembali ke aplikasi</a>
            @endif
        </div>
    </header>

    <main class="cl-main">
        @yield('content')
    </main>
</body>
</html>
