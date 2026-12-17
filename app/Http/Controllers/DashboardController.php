<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Color;
use App\Models\ColorSet;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductType;
use App\Support\Analytics;
use Illuminate\View\View;

/**
 * Each page is a shell its own script fills from the API. What sits above the
 * fold and decides its height (home's Por fazer strip, how many rows a list
 * will have) comes with the page, so nothing jumps when the script fills in.
 */
class DashboardController extends Controller
{
    public function home(): View
    {
        $unphotographed = Product::photographed(false);

        return view('dashboard.home', [
            // The strip names the piece when there is one, and counts otherwise.
            'unphotographed' => (clone $unphotographed)->count(),
            'firstUnphotographed' => $unphotographed->orderBy('id')->value('name'),
            'uncovered' => Collection::whereNull('image_url')->orderBy('id')->pluck('name'),
            'swatches' => Color::orderBy('id')->limit(3)->pluck('hex'),
            'asked' => (new Analytics)->weekEnquiries(),
            'now' => now(),
        ]);
    }

    /** The newest event as the home page's "Por onde andamos" draws it, for the Eventos page to preview. */
    public function eventPreview(): View
    {
        return view('dashboard.event-preview', ['editions' => Event::newestSeries()]);
    }

    public function types(): View
    {
        return view('dashboard.types', ['rows' => ProductType::count()]);
    }

    public function colors(): View
    {
        return view('dashboard.colors', ['rows' => ColorSet::count()]);
    }

    public function collections(): View
    {
        return view('dashboard.collections', ['rows' => Collection::count()]);
    }
}
