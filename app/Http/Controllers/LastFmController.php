<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Request;

/**
 * Listens page data.
 *
 * Last.fm's API now requires a Pro subscription, so data is read from
 * ListenBrainz (fed by Last.fm). Responses are reshaped into the same
 * JSON format Last.fm used, so resources/js/partials/lastfm.js works unchanged.
 */
class LastFmController extends Controller
{
    private string $user = "tomminodev";
    private string $baseEndpoint = "https://api.listenbrainz.org/1";

    // Recent Track Method
    public function recentTracks(): JsonResponse
    {
        $response = Http::timeout(10)->get("{$this->baseEndpoint}/user/{$this->user}/listens", [
            'count' => 15,
        ]);

        if ($response->failed()) {
            return $this->errorResponse();
        }

        $tracks = [];
        foreach ($response->json('payload.listens', []) as $listen) {
            $meta = $listen['track_metadata'];
            $tracks[] = [
                'name' => $meta['track_name'] ?? '',
                'artist' => ['#text' => $meta['artist_name'] ?? ''],
                'album' => ['#text' => $meta['release_name'] ?? ''],
                'image' => $this->images($this->coverUrl($meta['mbid_mapping']['caa_release_mbid'] ?? null)),
            ];
        }

        return response()->json(['recenttracks' => ['track' => $tracks]]);
    }

    public function topArtist(): JsonResponse
    {
        $response = Http::timeout(10)->get("{$this->baseEndpoint}/stats/user/{$this->user}/artists", [
            'range' => 'all_time',
            'count' => 20,
        ]);

        if ($response->failed()) {
            return $this->errorResponse();
        }

        // 204 = stats not computed yet: return an empty list
        $artists = [];
        foreach ($response->json('payload.artists', []) ?? [] as $artist) {
            $name = $artist['artist_name'] ?? '';
            $artists[] = [
                'name' => $name,
                'playcount' => $artist['listen_count'] ?? 0,
                'url' => 'https://www.last.fm/music/' . rawurlencode($name),
                // artist photos are fetched from Deezer by the frontend
                'image' => $this->images(''),
            ];
        }

        return response()->json(['topartists' => ['artist' => $artists]]);
    }

    public function topAlbum(): JsonResponse
    {
        $response = Http::timeout(10)->get("{$this->baseEndpoint}/stats/user/{$this->user}/releases", [
            'range' => 'all_time',
            'count' => 20,
        ]);

        if ($response->failed()) {
            return $this->errorResponse();
        }

        // 204 = stats not computed yet: return an empty list
        $albums = [];
        foreach ($response->json('payload.releases', []) ?? [] as $release) {
            $artistName = $release['artist_name'] ?? '';
            $albumName = $release['release_name'] ?? '';
            $albums[] = [
                'name' => $albumName,
                'playcount' => $release['listen_count'] ?? 0,
                'url' => 'https://www.last.fm/music/' . rawurlencode($artistName) . '/' . rawurlencode($albumName),
                'image' => $this->images($this->coverUrl($release['caa_release_mbid'] ?? null)),
            ];
        }

        return response()->json(['topalbums' => ['album' => $albums]]);
    }

    public function fetchArtistsImages(Request $request): JsonResponse
    {
        $deezerEndpoint = 'https://api.deezer.com/search/artist';
        $artists = explode(',', $request->query('artists'));

        $results = [];
        foreach ($artists as $artist) {
            // empty list (stats not ready yet) arrives as a single empty name
            if (trim($artist) === '') {
                continue;
            }
            $response = Http::get($deezerEndpoint, [
                'q' => trim($artist),
                'limit' => 1,
            ]);
            $data = $response->json();
            $results[trim($artist)] = $data['data'][0]['picture_xl'] ?? null;
        }
        return response()->json($results);
    }

    // Cover Art Archive image for a release, or '' if unknown
    private function coverUrl(?string $releaseMbid): string
    {
        return $releaseMbid ? "https://coverartarchive.org/release/{$releaseMbid}/front-250" : '';
    }

    // Last.fm-style image array: the frontend reads image[3]['#text']
    private function images(string $url): array
    {
        return array_fill(0, 4, ['#text' => $url]);
    }

    private function errorResponse(): JsonResponse
    {
        return response()->json(['error' => 'Listening data is temporarily unavailable.'], 502);
    }

    // return show view
    public function showLastFmView(): View
    {
        return view('layout.lastfm.lastfm');
    }
}
