<?php

namespace App\Models;

use App\Support\TypeIcons;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One thing a visitor did. Counters only: the table has no column that could
 * hold anything about the person.
 */
class StorefrontEvent extends Model
{
    public $timestamps = false;

    public const KINDS = ['visit', 'view', 'enquiry', 'search', 'filter'];

    public const TERM_MAX = 120;

    protected $fillable = ['kind', 'product_id', 'product_name', 'variant_id', 'size_id', 'facet', 'facet_id', 'term', 'results'];

    // A filter is recorded by the catalogue's query key and the item's id; the
    // owners' words for them are read when the dashboard asks.
    public const FACETS = [
        'collection_id' => ['collections', 'Coleção'],
        'type_id' => ['product_types', 'Tipo'],
        'material_id' => ['materials', 'Material'],
    ];

    // The figures the dashboard shows, in its order. Shared by the totals and the
    // daily series behind each, so a new figure is added once.
    public const TOTALS = ['visits', 'views', 'pieces', 'enquiries', 'searches'];

    private const FIGURES = "SUM(kind = 'visit') AS visits, SUM(kind = 'view') AS views, "
        ."SUM(kind = 'enquiry') AS enquiries, SUM(kind = 'search') AS searches, "
        ."COUNT(DISTINCT CASE WHEN kind = 'view' THEN COALESCE(product_id, product_name) END) AS pieces";

    public static function tidy(string $text): string
    {
        return mb_substr(implode(' ', preg_split('/\s+/u', trim($text))), 0, self::TERM_MAX);
    }

    /**
     * A piece is counted by its id while it exists, under its current name; a
     * deleted one by the name it had, and marked removed. Each row carries the
     * picture the products list shows for it (or the drawing its type lends),
     * so the home page asks nothing more per row.
     */
    private static function topProducts(int $days, int $top): array
    {
        $rows = self::window($days)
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
     * Everything the dashboard's home page shows for the last $days days, with
     * the window before it so each figure can say which way it is going.
     * Aggregated in SQL: a GROUP BY has no hundred-row ceiling.
     */
    public static function overview(int $days, int $top = 8): array
    {
        $started = DB::table('storefront_events')->min('created_at');

        return [
            'window' => [
                'days' => $days,
                // Before the first event there is no history, which is a
                // different thing from a quiet week.
                'counting_since' => $started ? str_replace(' ', 'T', $started) : null,
            ],
            'totals' => self::totals($days, 0),
            'daily' => self::daily($days),
            'previous' => self::totals($days, $days),
            'top_products' => self::topProducts($days, $top),
            // Which colourways get asked about: the answer to "what next".
            'top_color_sets' => self::window($days)
                ->join('product_variants as v', 'v.id', '=', 'e.variant_id')
                ->join('color_sets as cs', 'cs.id', '=', 'v.color_set_id')
                ->where('e.kind', 'enquiry')
                ->groupBy('cs.id', 'cs.name')
                ->selectRaw('cs.id, cs.name, COUNT(*) AS enquiries')
                ->orderByDesc('enquiries')->orderBy('cs.name')
                ->limit($top)->get()
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'enquiries' => (int) $r->enquiries])
                ->all(),
            // Named as the item is called now; one deleted since is left out.
            'top_filters' => self::window($days)
                ->leftJoin('collections as c', fn ($join) => $join->on('c.id', '=', 'e.facet_id')->where('e.facet', 'collection_id'))
                ->leftJoin('product_types as t', fn ($join) => $join->on('t.id', '=', 'e.facet_id')->where('e.facet', 'type_id'))
                ->leftJoin('materials as m', fn ($join) => $join->on('m.id', '=', 'e.facet_id')->where('e.facet', 'material_id'))
                ->where('e.kind', 'filter')
                ->groupBy('e.facet', 'e.facet_id', 'label')
                ->havingNotNull('label')
                ->selectRaw('e.facet, COALESCE(c.name, t.name, m.name) AS label, COUNT(*) AS count')
                ->orderByDesc('count')->orderBy('e.facet')->orderBy('label')
                ->limit($top)->get()
                ->map(fn ($r) => ['facet' => self::FACETS[$r->facet][1], 'label' => $r->label, 'count' => (int) $r->count])
                ->all(),
        ];
    }

    /**
     * How many pieces were added in the window, or null when the window reaches
     * back past the earliest dated piece: every piece that predates dating
     * carries the date the column arrived, and counting those would report the
     * whole back catalogue as new.
     */
    public static function piecesAdded(int $days): ?int
    {
        $earliest = DB::table('products')->min('created_at');
        $honest = $earliest === null
            || DB::selectOne('SELECT NOW() - INTERVAL ? DAY > ? AS honest', [$days, $earliest])->honest;

        return $honest
            ? DB::table('products')->whereRaw('created_at >= NOW() - INTERVAL ? DAY', [$days])->count()
            : null;
    }

    /**
     * The week's enquiries for the dashboard's greeting: how many, and the piece
     * (and colour, when one was chosen) asked about most. A deleted piece is
     * named as it was.
     *
     * @return array{count: int, piece: ?string, colour: ?string}
     */
    public static function weekEnquiries(): array
    {
        $enquiries = fn () => self::window(7)->where('e.kind', 'enquiry')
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

        return ['count' => self::window(7)->where('e.kind', 'enquiry')->count(), 'piece' => $piece, 'colour' => $colour];
    }

    /**
     * The events of one window, as `e`. $offsetDays shifts it back a whole
     * window. The current one has no upper bound on purpose: DATETIME keeps
     * whole seconds, and `< NOW()` would miss an event from this very second.
     */
    private static function window(int $days, int $offsetDays = 0): Builder
    {
        $query = DB::table('storefront_events as e');

        return $offsetDays === 0
            ? $query->whereRaw('e.created_at >= NOW() - INTERVAL ? DAY', [$days])
            : $query->whereRaw('e.created_at >= NOW() - INTERVAL ? DAY AND e.created_at < NOW() - INTERVAL ? DAY', [$days + $offsetDays, $offsetDays]);
    }

    private static function totals(int $days, int $offsetDays): array
    {
        $row = self::window($days, $offsetDays)->selectRaw(self::FIGURES)->first();

        return array_combine(self::TOTALS, array_map(fn ($key) => (int) $row->{$key}, self::TOTALS));
    }

    /**
     * Each figure's shape over the window, one value per day, silent days as
     * zeros: a line drawn straight from Monday to Friday over a quiet week
     * claims the week was busy. The days are MySQL's, so the series lines up
     * with the totals rather than with the web server's idea of today.
     */
    private static function daily(int $days): array
    {
        $byDay = self::window($days)
            ->selectRaw('DATE(e.created_at) AS day, '.self::FIGURES)
            ->groupBy('day')->get()->keyBy('day');

        $span = DB::selectOne('SELECT DATE(NOW() - INTERVAL ? DAY) AS first, DATE(NOW()) AS last', [$days - 1]);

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
