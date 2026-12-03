<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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

    /** "Jardim Público, Viana do Castelo" is in Viana do Castelo. */
    public function town(): ?string
    {
        return $this->location === null ? null : trim(Str::afterLast($this->location, ','));
    }

    /** Whether it has opened by $today (Y-m-d, the shop's day) and not yet closed. */
    public function isRunning(string $today): bool
    {
        return $this->starts_on->toDateString() <= $today && ! $this->isOver($today);
    }

    /** "daqui a 5 dias" until it opens, "a decorrer · até 24 dez" while it runs, nothing once over. */
    public function tag(string $today): ?string
    {
        if ($this->isOver($today)) {
            return null;
        }
        if (! $this->isRunning($today)) {
            $days = (int) Carbon::parse($today)->diffInDays($this->starts_on);

            return $days === 1 ? 'amanhã' : "daqui a {$days} dias";
        }

        $end = $this->ends_on ?? $this->starts_on;
        if ($end->toDateString() === $today) {
            return $this->starts_on->toDateString() === $today ? 'hoje' : 'a decorrer · último dia';
        }

        return "a decorrer · até {$end->day} ".Format::shortMonth($end);
    }

    private function isOver(string $today): bool
    {
        return ($this->ends_on ?? $this->starts_on)->toDateString() < $today;
    }
}
