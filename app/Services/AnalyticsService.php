<?php

namespace App\Services;

use App\Models\PageView;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AnalyticsService
{
    // how many rows each ranking shows
    private const LIMIT = 10;

    // Total visits and unique visitors
    // (the hash changes every day: who comes back on another day counts again)
    public function summary(int $days = 30): array
    {
        $row = $this->period($days)
            ->toBase()
            ->selectRaw('COUNT(*) as visits, COUNT(DISTINCT visitor_hash) as visitors')
            ->first();

        return [
            'visits' => (int) $row->visits,
            'visitors' => (int) $row->visitors,
        ];
    }

    // Visits per day (Y-m-d => visits), days without visits included
    public function visitsPerDay(int $days = 30): Collection
    {
        $visits = $this->period($days)
            ->toBase()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as visits')
            ->groupBy('day')
            ->pluck('visits', 'day');

        $start = $this->startDate($days);

        return collect(range(0, $days - 1))->mapWithKeys(function ($offset) use ($start, $visits) {
            $day = $start->copy()->addDays($offset)->toDateString();

            return [$day => (int) $visits->get($day, 0)];
        });
    }

    public function topPages(int $days = 30): Collection
    {
        return $this->ranking($days, 'path');
    }

    // External referrers grouped by host: MySQL counts by URL, PHP sums the URLs of the same site
    public function topReferrers(int $days = 30): Collection
    {
        $ownHost = $this->host(config('app.url'));

        return $this->period($days)
            ->toBase()
            ->select('referrer')
            ->selectRaw('COUNT(*) as visits')
            ->whereNotNull('referrer')
            ->groupBy('referrer')
            ->get()
            ->groupBy(fn ($row) => $this->host($row->referrer) ?? '')
            // skip invalid referrers and internal navigation
            ->except(['', $ownHost])
            ->map(fn ($rows, $host) => (object) [
                'label' => $host,
                'visits' => (int) $rows->sum('visits'),
            ])
            ->sortBy([['visits', 'desc'], ['label', 'asc']])
            ->take(self::LIMIT)
            ->values();
    }

    public function topUtmSources(int $days = 30): Collection
    {
        return $this->ranking($days, 'utm_source');
    }

    public function topCountries(int $days = 30): Collection
    {
        return $this->ranking($days, 'country');
    }

    public function topDevices(int $days = 30): Collection
    {
        return $this->ranking($days, 'device');
    }

    public function topBrowsers(int $days = 30): Collection
    {
        return $this->ranking($days, 'browser');
    }

    // Top values of a column, as rows with label and visits.
    // $column goes into raw SQL: pass only fixed names, never user input.
    // DeviceDetector saves '' or UNK when it does not recognise something
    private function ranking(int $days, string $column): Collection
    {
        return $this->period($days)
            ->toBase()
            ->selectRaw("CASE WHEN {$column} IN ('', 'UNK') THEN 'Unknown' ELSE {$column} END as label")
            ->selectRaw('COUNT(*) as visits')
            ->whereNotNull($column)
            ->groupBy('label')
            ->orderByDesc('visits')
            ->orderBy('label')
            ->limit(self::LIMIT)
            ->get();
    }

    // Page views of the last N calendar days, today included
    private function period(int $days): Builder
    {
        return PageView::where('created_at', '>=', $this->startDate($days));
    }

    private function startDate(int $days): CarbonInterface
    {
        return now()->startOfDay()->subDays($days - 1);
    }

    // Host of a URL without www, so scheme and port do not matter
    private function host(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return $host ? Str::chopStart(Str::lower($host), 'www.') : null;
    }
}
