<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use App\Models\PageView;
use DeviceDetector\DeviceDetector;
use GeoIp2\Database\Reader;

class TrackPageView
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // check if I'm logged in and skip my visits AND other checks
        if (auth()->check() || !$request->isMethod('GET') || session('skip_tracking') || $request->cookie('no_track') || $request->is('login', 'analytics', 'last-fm/*', 'top-artist', 'top-album', 'fetch-artists-images', 'sitemap.xml', 'llms.txt')) {
            return $next($request);
        }

        $deviceDetector = new DeviceDetector($request->userAgent() ?? '');
        $deviceDetector->parse();
        // check for bot skipping its data
        if ($deviceDetector->isBot()) {
            return $next($request);
        }

        // get request IP and user agent and info for building visitor_hash
        $ip = $request->ip();
        $userAgent = $request->userAgent();
        $info = now()->toDateString() . config('app.key');

        // geolocation: in local Docker the IP is private, so use a fake public one
        $geoIp = app()->environment('local') ? '8.8.8.8' : $ip;
        $country = null;
        $region = null;
        $city = null;

        try {
            $reader = new Reader(storage_path('app/geoip/dbip-city-lite-2026-12.mmdb'));
            $record = $reader->city($geoIp);

            $country = $record->country->isoCode;
            $region = $record->mostSpecificSubdivision->name;
            $city = $record->city->name;
        } catch (\Throwable $e) {
            // IP not found or file missing: leave geo fields empty
            // (log only the error type: the message contains the visitor's IP)
            Log::warning('GeoIP fallito: ' . $e::class);
        }

        $data = [
            'path'         => $request->path(),
            'referrer'     => Str::limit($request->header('referer') ?? '', 255, '') ?: null,
            'utm_source'   => $request->query('utm_source'),
            'language'     => $request->getPreferredLanguage(),
            // getting information using DeviceDetector
            'device'       => $deviceDetector->getDeviceName(),
            'browser'      => $deviceDetector->getClient('name'),
            'os'           => $deviceDetector->getOs('name'),
            // geolocation from DB-IP
            'country'      => $country,
            'region'       => $region,
            'city'         => $city,
            // daily hash: no IP stored
            'visitor_hash' => hash('sha256', $ip . $userAgent . $info),
        ];

        // Create Record
        PageView::create($data);

        // going to next request
        return $next($request);
    }
}