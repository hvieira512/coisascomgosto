<?php

namespace App\Support;

use App\Models\Product;
use App\Models\StorefrontEvent;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What the dashboard reads back out of the storefront event log, as of one
 * instant: `new Analytics` reads MySQL's clock once, and every window of its
 * answers is measured from that. Each query reading NOW() for itself let a
 * second tick between the current window and the one before it, and an event
 * on the boundary was counted in both.
 */
class Analytics
{
    // The figures the dashboard shows, in its order. Shared by the totals and the
    // daily series behind each, so a new figure is added once.
    public const TOTALS = ['visits', 'views', 'pieces', 'enquiries', 'searches'];

    private const FIGURES = "SUM(kind = 'visit') AS visits, SUM(kind = 'view') AS views, "
        ."SUM(kind = 'enquiry') AS enquiries, SUM(kind = 'search') AS searches, "
        ."COUNT(DISTINCT CASE WHEN kind = 'view' THEN COALESCE(product_id, product_name) END) AS pieces";

    private readonly string $now;

    public function __construct()
    {
        $this->now = DB::scalar('SELECT NOW()');
    }

    /**
     * Everything the dashboard's home page shows for the last $days days, with
     * the window before it so each figure can say which way it is going.
     * Aggregated in SQL: a GROUP BY has no hundred-row ceiling.
     */
    public function overview(int $days, int $top = 8): array
    {
        $started = DB::table('storefront_events')->min('created_at');

        return [
            'window' => [
                'days' => $days,
                // Before the first event there is no history, which is a
                // different thing from a quiet week.
                'counting_since' => $started ? str_replace(' ', 'T', $started) : null,
            ],
            'totals' => $this->totals($days, 0),
            'daily' => $this->daily($days),
            'previous' => $this->totals($days, $days),
            'top_products' => $this->topProducts($days, $top),
            // Which colourways get asked about: the answer to "what next".
            'top_color_sets' => $this->window($days)
                ->join('product_variants as v', 'v.id', '=', 'e.variant_id')
                ->join('color_sets as cs', 'cs.id', '=', 'v.color_set_id')
                ->where('e.kind', 'enquiry')
                ->groupBy('cs.id', 'cs.name')
                ->selectRaw('cs.id, cs.name, COUNT(*) AS enquiries')
                ->orderByDesc('enquiries')->orderBy('cs.name')
                ->limit($top)->get()
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'enquiries' => (int) $r->enquiries])
                ->all(),
            'top_filters' => $this->topFilters($days, $top),
        ];
    }

    /**
     * The week's enquiries for the dashboard's greeting: how many, and the piece
     * (and colour, when one was chosen) asked about most. A deleted piece is
     * named as it was.
     *
     * @return array{count: int, piece: ?string, colour: ?string}
     */
    public function weekEnquiries(): array
    {
        $enquiries = fn () => $this->window(7)->where('e.kind', 'enquiry')
            ->leftJoin('products as p', 'p.id', '=', 'e.product_id')
            ->whereRaw('COALESCE(p.name, e.product_name) IS NOT NULL');
        // The piece first, by all its asking; then, of that piece, the colour asked most.
        $piece = $enquiries()->groupBy('piece')
            ->selectRaw('COALESCE(p.name, e.product_name) AS piece, COUNT(*) AS asked')
            ->orderByDesc('asked')->orderBy('piece')
            ->first()?->piece;
        $colour = $piece === null ? null : $enquiries()
            ->join('product_variants as v', 'v.id', '=', 'e.variant_id')
            ->join('color_sets as cs', 'cs.id', '=', 'v.color_set_id')
            ->whereRaw('COALESCE(p.name, e.product_name) = ?', [$piece])
            ->groupBy('cs.name')
            ->selectRaw('cs.name AS colour, COUNT(*) AS asked')
            ->orderByDesc('asked')->orderBy('colour')
            ->first()?->colour;

        return ['count' => $this->window(7)->where('e.kind', 'enquiry')->count(), 'piece' => $piece, 'colour' => $colour];
    }

    /** Named as the item is called now; one deleted since is left out. */
    private function topFilters(int $days, int $top): array
    {
        $query = $this->window($days)->where('e.kind', 'filter');
        $names = [];
        foreach (StorefrontEvent::FACETS as $facet => [$model]) {
            $alias = "f_{$facet}";
            $query->leftJoin((new $model)->getTable()." as {$alias}",
                fn ($join) => $join->on("{$alias}.id", '=', 'e.facet_id')->where('e.facet', $facet));
            $names[] = "{$alias}.name";
        }

        return $query->groupBy('e.facet', 'e.facet_id', 'label')
            ->havingNotNull('label')
            ->selectRaw('e.facet, COALESCE('.implode(', ', $names).') AS label, COUNT(*) AS count')
            ->orderByDesc('count')->orderBy('e.facet')->orderBy('label')
            ->limit($top)->get()
            ->map(fn ($r) => ['facet' => StorefrontEvent::FACETS[$r->facet][1], 'label' => $r->label, 'count' => (int) $r->count])
            ->all();
    }

    /**
     * A piece is counted by its id while it exists, under its current name; a
     * deleted one by the name it had, and marked removed. Each row carries the
     * picture the products list shows for it (or the drawing its type lends),
     * so the home page asks nothing more per row.
     */
    private function topProducts(int $days, int $top): array
    {
        $rows = $this->window($days)
            ->leftJoin('products as p', 'p.id', '=', 'e.product_id')
            ->whereIn('e.kind', ['view', 'enquiry'])
            ->groupBy('e.product_id', 'removed_name')
            ->selectRaw("e.product_id AS id, IF(e.product_id IS NULL, e.product_name, NULL) AS removed_name, MAX(p.name) AS name, SUM(e.kind = 'view') AS views, SUM(e.kind = 'enquiry') AS enquiries")
            ->orderByDesc('views')->orderByDesc('enquiries')->orderByRaw('COALESCE(name, removed_name)')
            ->limit($top)->get();

        $products = Product::with(['type', 'variants.images'])
            ->findMany($rows->pluck('id')->filter())->keyBy('id');

        return $rows->map(function ($r) use ($products) {
            $product = $products->get($r->id);
            $image = $product?->coverVariant()?->images->first();

            return [
                'id' => $r->id,
                'name' => $r->name ?? $r->removed_name,
                'removed' => $r->id === null,
                'views' => (int) $r->views,
                'enquiries' => (int) $r->enquiries,
                'primary_image' => $image ? ['url' => $image->url] : null,
                'type' => $product ? ['icon' => TypeIcons::for($product->type->icon, $product->type->name)] : null,
            ];
        })->all();
    }

    /**
     * The events of one window, as `e`. $offsetDays shifts it back a whole
     * window. The current one has no upper bound on purpose: DATETIME keeps
     * whole seconds, and `< now` would miss an event from this very second.
     */
    private function window(int $days, int $offsetDays = 0): Builder
    {
        $query = DB::table('storefront_events as e');

        return $offsetDays === 0
            ? $query->whereRaw('e.created_at >= ? - INTERVAL ? DAY', [$this->now, $days])
            : $query->whereRaw('e.created_at >= ? - INTERVAL ? DAY AND e.created_at < ? - INTERVAL ? DAY',
                [$this->now, $days + $offsetDays, $this->now, $offsetDays]);
    }

    private function totals(int $days, int $offsetDays): array
    {
        $row = $this->window($days, $offsetDays)->selectRaw(self::FIGURES)->first();

        return array_combine(self::TOTALS, array_map(fn ($key) => (int) $row->{$key}, self::TOTALS));
    }

    /**
     * Each figure's shape over the window, one value per day, silent days as
     * zeros: a line drawn straight from Monday to Friday over a quiet week
     * claims the week was busy. The days are MySQL's, so the series lines up
     * with the totals rather than with the web server's idea of today.
     */
    private function daily(int $days): array
    {
        $byDay = $this->window($days)
            ->selectRaw('DATE(e.created_at) AS day, '.self::FIGURES)
            ->groupBy('day')->get()->keyBy('day');

        $span = DB::selectOne('SELECT DATE(? - INTERVAL ? DAY) AS first, DATE(?) AS last', [$this->now, $days - 1, $this->now]);

        $series = array_fill_keys(self::TOTALS, []);
        for ($day = Carbon::parse($span->first); $day->lte($span->last); $day->addDay()) {
            $row = $byDay[$day->toDateString()] ?? null;
            foreach (self::TOTALS as $key) {
                $series[$key][] = $row ? (int) $row->{$key} : 0;
            }
        }

        return $series;
    }
}
