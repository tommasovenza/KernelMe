<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\Request;
use App\Services\AnalyticsService;

class AnalyticsController extends Controller
{
    // allowed periods in days
    private const PERIODS = [7, 30, 90];

    // Show Analytics Page
    public function showAnalytics(Request $request, AnalyticsService $analytics): View
    {
        // get period, falling back to 30 days
        $days = $request->integer('days', 30);
        if (!in_array($days, self::PERIODS, true)) {
            $days = 30;
        }

        // return view
        return view('layout.analytics', [
            'days' => $days,
            'periods' => self::PERIODS,
            'summary' => $analytics->summary($days),
            'visitsPerDay' => $analytics->visitsPerDay($days),
            'pages' => $analytics->topPages($days),
            'referrers' => $analytics->topReferrers($days),
            'utmSources' => $analytics->topUtmSources($days),
            'countries' => $analytics->topCountries($days),
            'devices' => $analytics->topDevices($days),
            'browsers' => $analytics->topBrowsers($days),
        ]);
    }
}
