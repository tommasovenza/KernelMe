<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AnalyticsService;

class AnalyticsController extends Controller
{
    //
    public function showAnalytics(Request $request, AnalyticsService $analytics)
    {
       return $analytics->topPages();
    }
}
