<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Client\Response;
use Symfony\Component\HttpFoundation\Request;

/**
 * Listens page data.
 *
 * Last.fm's API now requires a Pro subscription, so:
 * - recent tracks and "now playing" come from stats.fm (synced with Spotify in near real time);
 * - top artists and albums come from ListenBrainz (full history since 2009).
 * Responses are reshaped into the JSON format Last.fm used,
 * so resources/js/partials/lastfm.js keeps working.
 */
class LastFmController extends Controller
{
    private string $user = "tomminodev";
    private string $baseEndpoint = "https://api.listenbrainz.org/1";
    // ListenBrainz requires an identifying User-Agent, or it may block requests as bots
    private string $userAgent = "KernelMe/1.0 ( https://tommasovenza.com )";

    private string $statsFmUser = "1167741370";
    private string $statsFmEndpoint = "https://api.stats.fm/api/v1";

    // Recent Track Method: stats.fm first, ListenBrainz as fallback
    public function recentTracks(): JsonResponse
    {
        $tracks = $this->statsFmRecentTracks() ?? $this->listenBrainzRecentTracks();

        if ($tracks === null) {
            return $this->errorResponse();
        }

        return response()->json(['recenttracks' => ['track' => $tracks]]);
    }

    // What is playing right now on Spotify (null when nothing is playing)
    public function nowPlaying(): JsonResponse
    {
        $response = Http::timeout(10)->get("{$this->statsFmEndpoint}/users/{$this->statsFmUser}/streams/current");

        if ($response->failed()) {
            return $this->errorResponse();
        }

        $item = $response->json('item');
        if (!$item || empty($item['isPlaying'])) {
            return response()->json(['nowplaying' => null]);
        }

        $track = $item['track'];
        $spotifyId = $track['externalIds']['spotify'][0] ?? null;

        return response()->json(['nowplaying' => [
            'name' => $track['name'] ?? '',
            'artist' => $this->joinArtists($track['artists'] ?? []),
            'album' => $track['albums'][0]['name'] ?? '',
            'image' => $track['albums'][0]['image'] ?? '',
            'url' => $spotifyId ? "https://open.spotify.com/track/{$spotifyId}" : null,
        ]]);
    }

    // stats.fm recent streams in Last.fm format, or null on failure
    private function statsFmRecentTracks(): ?array
    {
        $response = Http::timeout(10)->get("{$this->statsFmEndpoint}/users/{$this->statsFmUser}/streams/recent", [
            'limit' => 15,
        ]);

        if ($response->failed()) {
            return null;
        }

        $tracks = [];
        foreach (array_slice($response->json('items', []) ?? [], 0, 15) as $stream) {
            $track = $stream['track'] ?? [];
            $tracks[] = [
                'name' => $track['name'] ?? '',
                'artist' => ['#text' => $this->joinArtists($track['artists'] ?? [])],
                'album' => ['#text' => $track['albums'][0]['name'] ?? ''],
                'image' => $this->images($track['albums'][0]['image'] ?? ''),
            ];
        }

        return $tracks;
    }

    // ListenBrainz recent listens in Last.fm format, or null on failure
    private function listenBrainzRecentTracks(): ?array
    {
        $response = $this->listenBrainz("/user/{$this->user}/listens", [
            'count' => 15,
        ]);

        if ($response === null) {
            return null;
        }

        $tracks = [];
        foreach ($response->json('payload.listens', []) as $listen) {
            $meta = $listen['track_metadata'];
            $tracks[] = [
                'name' => $meta['track_name'] ?? '',
                'artist' => ['#text' => $meta['artist_name'] ?? ''],
                'album' => ['#text' => $meta['release_name'] ?? ''],
                'image' => $this->images($this->albumCover(
                    $meta['mbid_mapping']['caa_release_mbid'] ?? null,
                    $meta['artist_name'] ?? '',
                    $meta['release_name'] ?? ''
                )),
            ];
        }

        return $tracks;
    }

    public function topArtist(): JsonResponse
    {
        $response = $this->listenBrainz("/stats/user/{$this->user}/artists", [
            'range' => 'all_time',
            'count' => 20,
        ]);

        if ($response === null) {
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
        $response = $this->listenBrainz("/stats/user/{$this->user}/releases", [
            'range' => 'all_time',
            'count' => 20,
        ]);

        if ($response === null) {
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
                'image' => $this->images($this->albumCover($release['caa_release_mbid'] ?? null, $artistName, $albumName)),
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

    // Album cover: Cover Art Archive when ListenBrainz knows the release,
    // otherwise a Deezer album search (cached for 30 days). '' if not found.
    private function albumCover(?string $releaseMbid, string $artist, string $album): string
    {
        if ($releaseMbid) {
            return "https://coverartarchive.org/release/{$releaseMbid}/front-250";
        }
        if ($album === '') {
            return '';
        }

        $cacheKey = 'deezer-cover:' . md5(mb_strtolower("{$artist}|{$album}"));

        // a null result (Deezer down) is not cached, so it is retried next time
        return Cache::remember($cacheKey, now()->addDays(30), function () use ($artist, $album) {
            $response = Http::timeout(5)->get('https://api.deezer.com/search/album', [
                'q' => "{$artist} {$album}",
                'limit' => 1,
            ]);
            if ($response->failed()) {
                return null;
            }

            $first = $response->json('data.0');
            $deezerArtist = mb_strtolower(trim($first['artist']['name'] ?? ''));

            // avoid wrong covers: the artist must match
            if ($deezerArtist === '' || !str_contains(mb_strtolower($artist), $deezerArtist)) {
                return '';
            }
            return $first['cover_medium'] ?? '';
        }) ?? '';
    }

    // GET to ListenBrainz; null on HTTP errors or a non-JSON body (e.g. an anti-bot page)
    private function listenBrainz(string $path, array $query): ?Response
    {
        $response = Http::timeout(10)
            ->withUserAgent($this->userAgent)
            ->get($this->baseEndpoint . $path, $query);

        if ($response->failed()) {
            return null;
        }

        // 204 = stats not computed yet: empty body, but a valid answer
        if ($response->status() !== 204 && !is_array($response->json())) {
            return null;
        }

        return $response;
    }

    // "Artist A, Artist B"
    private function joinArtists(array $artists): string
    {
        return implode(', ', array_map(fn ($artist) => $artist['name'] ?? '', $artists));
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
