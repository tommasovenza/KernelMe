<?php

namespace App\Services;

use App\Models\PageView;

class AnalyticsService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function topPages($days = 30)
    {
        $query = PageView::select('path')
                    ->selectRaw('COUNT(*) as visits')
                    ->where('created_at','>=', now()->subDays($days))
                    ->groupBy('path')
                    ->orderByDesc('visits')
                    ->limit(10)
                    ->get();
        // view
        return view('layout.analytics', ['data' => $query]);
    }
}
