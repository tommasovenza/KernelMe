<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PostController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LastFmController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AnalyticsController;
use App\Models\Post;

// Home Route
Route::get('/', function (\Illuminate\Http\Request $request) {
    // Link header: tells AI agents where the site summary (llms.txt) is
    $link = '<' . url('/llms.txt') . '>; rel="describedby"; type="text/plain"';

    // AI agents that ask for Markdown get the site summary instead of the HTML page;
    // "Vary: Accept" keeps any cache from mixing the two versions
    if (str_contains($request->header('Accept', ''), 'text/markdown')) {
        return response()
            ->view('llms', ['posts' => Post::orderByDesc('date')->get()])
            ->header('Content-Type', 'text/markdown; charset=utf-8')
            ->header('Link', $link)
            ->header('Vary', 'Accept');
    }

    return response()
        ->view('layout.home')
        ->header('Link', $link)
        ->header('Vary', 'Accept');
})->name('home');

// Music Route
Route::get('/music', function () {
    return view('layout.music');
})->name('music');

// Privacy Policy Route
Route::get('/privacy-policy', function () {
    return view('layout.privacy');
})->name('privacy');

// Post Controller Routes
Route::get('/blog', [PostController::class, 'getPostsBlog'])->name('blog');
// Admin Routes for adding Posts
Route::middleware(['auth', 'throttle:20,1'])->group(function () {
    Route::get('/posts/create', [PostController::class, 'postCreate'])->name('post.create');
    Route::post('/posts/store', [PostController::class, 'postStore'])->name('post.store');
    Route::delete('/posts/{post}', [PostController::class, 'postDestroy'])->name('post.destroy');

    // Analytics Route
    Route::get('/analytics', [AnalyticsController::class, 'showAnalytics'])->name('analytics');
});
// Show Post
Route::get('/posts/{post}', [PostController::class, 'postShow'])->name('post.show');

// Contact Form Controller
Route::get('/contacts', [ContactController::class, 'showContactPage'])->name('contacts');
Route::post('/contact-form', [ContactController::class, 'submitContactForm'])
    ->name('contact-form')
    ->middleware('throttle:10,1');

// User form
Route::get('/login', [UserController::class, 'showLogin'])->name('show-login')->middleware('guest');;
Route::post('/auth', [UserController::class, 'authUser'])->name('auth-user')->middleware('throttle:10,1');
Route::post('/logout', [UserController::class, 'logout'])->name('logout')->middleware('auth');

// Last Fm API
Route::get('/my-listens', [LastFmController::class, 'showLastFmView'])->name('listens'); // show view
// added middleware for these API routes
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/last-fm/recent-tracks', [LastFmController::class, 'recentTracks']); // recent tracks
    Route::get('/last-fm/now-playing', [LastFmController::class, 'nowPlaying']); // now playing
    Route::get('/top-artist', [LastFmController::class, 'topArtist']); // top artist
    Route::get('/top-album', [LastFmController::class, 'topAlbum']); // top album
    Route::get('/fetch-artists-images', [LastFmController::class, 'fetchArtistsImages']); // fetch artists images
});

// llms.txt: site summary for AI assistants, built from the posts in the database
// (plain text: the view prints titles unescaped, so ' does not become &#039;)
Route::get('/llms.txt', function () {
    $posts = Post::orderByDesc('date')->get();

    return response()
        ->view('llms', compact('posts'))
        ->header('Content-Type', 'text/plain; charset=utf-8');
});

// Sitemap Route    
Route::get('/sitemap.xml', function () {
    $posts = Post::all();

    return response()
        ->view('sitemap', compact('posts'))
        ->header('Content-Type', 'application/xml');
});
