<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/** A list's page, limit and search from the query string, and the `pagination` block it answers with. */
trait Paginates
{
    public const DEFAULT_LIMIT = 10;

    // public/static/js/core/api.js pages whole lists at exactly this many.
    public const MAX_LIMIT = 100;

    /** [page, limit, offset] from the query string, 400 on nonsense. */
    protected function paging(Request $request): array
    {
        $page = $this->positiveInt($request, 'page', 1);
        $limit = min($this->positiveInt($request, 'limit', self::DEFAULT_LIMIT), self::MAX_LIMIT);

        return [$page, $limit, ($page - 1) * $limit];
    }

    protected function pagination(int $total, int $page, int $limit): array
    {
        return ['total' => $total, 'page' => $page, 'pages' => intdiv($total + $limit - 1, $limit), 'limit' => $limit];
    }

    /**
     * A page of $query under $key, searched by name when ?q= is given.
     * $prepare sees the page's models before they are serialised.
     */
    protected function pageOf(Request $request, $query, string $key, string $resource, array $searchColumns = ['name'], ?callable $prepare = null): array
    {
        [$page, $limit, $offset] = $this->paging($request);

        $term = trim((string) $request->query->get('q'));
        if ($term !== '') {
            // Searched for as typed: % and _ are LIKE's wildcards.
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
            $query->where(function ($q) use ($term, $searchColumns) {
                foreach ($searchColumns as $column) {
                    $q->orWhere($column, 'like', "%{$term}%");
                }
            });
        }

        $total = (clone $query)->toBase()->getCountForPagination();
        $rows = $query->offset($offset)->limit($limit)->get();
        if ($prepare) {
            $prepare($rows);
        }

        return [
            $key => $resource::collection($rows)->resolve($request),
            'pagination' => $this->pagination($total, $page, $limit),
        ];
    }

    /** Ids from a query parameter that may repeat: ?type_id=1&type_id=5. */
    protected function idList(Request $request, string $key): array
    {
        preg_match_all('/(?:^|&)'.preg_quote($key, '/').'(?:%5B%5D|\[\])?=([^&]*)/', (string) $request->server('QUERY_STRING'), $m);

        return array_values(array_filter(array_map(
            fn ($v) => filter_var(urldecode($v), FILTER_VALIDATE_INT, ['flags' => FILTER_NULL_ON_FAILURE]),
            $m[1],
        ), fn ($v) => $v !== null));
    }

    private function positiveInt(Request $request, string $key, int $default): int
    {
        $raw = $request->query->get($key, $default);
        $value = filter_var($raw, FILTER_VALIDATE_INT, ['flags' => FILTER_NULL_ON_FAILURE]);

        if ($value === null) {
            abort(400, "'{$key}' must be an integer, got '{$raw}'");
        }
        if ($value < 1) {
            abort(400, "'{$key}' must be 1 or greater, got {$value}");
        }

        return $value;
    }
}
