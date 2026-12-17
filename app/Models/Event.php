<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** A fair, market or show the workshop took part in. */
class Event extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'location', 'description', 'starts_on', 'ends_on', 'url'];

    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d'];
    }

    /**
     * Every event, newest first, with the editions of a recurring one gathered
     * into a single group. The groups come in the order of their newest edition.
     *
     * @return Collection<int, Collection<int, Event>>
     */
    public static function series(): Collection
    {
        return static::query()->with('photos')->orderByDesc('starts_on')->orderByDesc('id')->get()
            ->groupBy(fn (self $event) => $event->seriesName())
            ->values();
    }

    /**
     * The editions of the newest event's series, as series() would group them,
     * with only their photographs loaded.
     */
    public static function newestSeries(): ?Collection
    {
        $events = static::query()->orderByDesc('starts_on')->orderByDesc('id')->get();
        $newest = $events->first()?->seriesName();

        return $newest === null ? null
            : $events->filter(fn (self $event) => $event->seriesName() === $newest)->values()->load('photos');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class)->orderBy('position')->orderBy('id');
    }

    /** What a photograph of it shows: "Feira de Artesanato, 2025". */
    public function photoAlt(): string
    {
        return "{$this->seriesName()}, {$this->starts_on->year}";
    }

    /** "XXIV Exposição/Feira…" and "XXIII Exposição/Feira…" are two years of one event. */
    public function seriesName(): string
    {
        return preg_replace('/^[IVXLCDM]+\s+/', '', trim($this->name));
    }
}
