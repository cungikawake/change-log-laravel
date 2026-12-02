<?php

namespace SpbeBali\Changelog\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use SpbeBali\Changelog\Models\ChangeLog;

class ChangeLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['type', 'source', 'author', 'from', 'to', 'q']);

        $logs = $this->filtered($filters)
            ->orderByDesc('committed_at')
            ->orderByDesc('id')
            ->paginate((int) config('changelog.per_page', 25))
            ->withQueryString();

        $base = ChangeLog::query()->forCurrentSystem();

        return view('changelog::index', [
            'logs' => $logs,
            'filters' => $filters,
            'counts' => (clone $base)->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
            'agentCount' => (clone $base)->where('source', 'agent')->count(),
            'total' => (clone $base)->count(),
            'developers' => (clone $base)->whereNotNull('author_name')->distinct()->orderBy('author_name')->pluck('author_name'),
        ]);
    }

    public function show($changeLog)
    {
        $log = ChangeLog::query()->forCurrentSystem()->findOrFail($changeLog);

        return view('changelog::show', ['log' => $log]);
    }

    protected function filtered(array $filters)
    {
        $query = ChangeLog::query()->forCurrentSystem();

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (! empty($filters['author'])) {
            $query->where('author_name', $filters['author']);
        }

        if (! empty($filters['from']) && ($from = $this->date($filters['from']))) {
            $query->where('committed_at', '>=', $from->startOfDay());
        }

        if (! empty($filters['to']) && ($to = $this->date($filters['to']))) {
            $query->where('committed_at', '<=', $to->endOfDay());
        }

        if (! empty($filters['q'])) {
            $keyword = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)
                    ->orWhere('commit_hash', 'like', $keyword);
            });
        }

        return $query;
    }

    protected function date(string $value): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
