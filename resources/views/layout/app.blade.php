<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    {{-- Title with fallback --}}
    <title>
        @yield('title', 'Tommaso Venza | Laravel, PHP and JS Web Developer')
    </title>
    {{-- Google Site Verification --}}
    <meta name="google-site-verification" content="rVlyrpC5Iws3rTVsW-kcUWIaq9wXMJdCpl8SHu5zL5Q" />
    {{-- Meta description con fallback --}}
    <meta name="description" content="@yield('meta_description', 'Portfolio of Tommaso Venza, web developer working with Laravel, PHP and JavaScript. I build web applications, internal tools and content-driven sites.')">
    {{-- Open Graph base --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tommaso Venza">
    <meta property="og:title" content="@yield('og_title', View::yieldContent('title', 'Tommaso Venza | Laravel & PHP Web Developer'))">
    <meta property="og:description" content="@yield('og_description', View::yieldContent('meta_description', 'Portfolio of Tommaso Venza, web developer working with Laravel, PHP and JavaScript. I build web applications, internal tools and content-driven sites.'))">
    <meta property="og:url" content="@yield('og_url', url()->current())">
    <meta property="og:image" content="{{ asset('img/og-image.jpg') }}">
    {{-- Private pages set "robots" and have no canonical --}}
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @else
        {{-- Canonical --}}
        <link rel="canonical" href="@yield('canonical', url()->current())">
    @endif
    {{-- Favicon --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('/images/head.ico') }}" />
    {{-- Token --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Structured data (JSON-LD): who runs the site, read by Google and AI assistants --}}
    @php
        $jsonLdFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;
        $siteJsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Person',
                    '@id' => url('/') . '#person',
                    'name' => 'Tommaso Venza',
                    'url' => url('/'),
                    'image' => asset('images/blog/author.webp'),
                    'jobTitle' => 'Web Developer',
                    'email' => 'tommasovenza@gmail.com',
                    'knowsAbout' => ['Laravel', 'PHP', 'JavaScript', 'MySQL', 'Tailwind CSS'],
                    'contactPoint' => [
                        '@type' => 'ContactPoint',
                        'contactType' => 'personal',
                        'email' => 'tommasovenza@gmail.com',
                        'url' => route('contacts'),
                    ],
                    'sameAs' => [
                        'https://github.com/tommasovenza',
                        'https://www.linkedin.com/in/tommasovenza/',
                        'https://x.com/tomminoDev',
                        'https://www.facebook.com/tommibommi',
                        'https://www.instagram.com/tommasovenza/',
                    ],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'name' => 'Tommaso Venza',
                    'url' => url('/'),
                    'publisher' => ['@id' => url('/') . '#person'],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($siteJsonLd, $jsonLdFlags) !!}</script>
    @stack('jsonld')
    {{-- Vite Includes --}}
    @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])
</head>

<body class="dark-theme">
    <header class="header">
        <div class="container">
            <div class="logo">
                <a href="{{ route('home') }}" class="block flex items-center gap-4">
                    <div class="image-logo">
                        <img src="{{ asset('images/head.ico') }}" alt="logo">
                    </div>
                    <div class="image-text">
                        <span class="text-xl">Tommaso Venza</span>
                    </div>
                </a>
            </div>

            {{-- Navigation and Navbar List --}}
            <div class="navigation">
                <ul class="navbar-list">
                    <li><a href="/">Home</a></li>
                    <li><a href="{{ route('blog') }}">Blog</a></li>
                    <li><a href="{{ route('music') }}">Music</a></li>
                    <li><a href="{{ route('listens') }}">Listens</a></li>
                    <li><a href="{{ route('contacts') }}">Contacts</a></li>
                    {{-- If Auth --}}
                    @auth
                        <li><a href="{{ route('analytics') }}">Analytics</a></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit">Logout</button>
                            </form>
                        </li>
                    @endauth
                    <li>
                        <a href="#" class="icon">
                            {{-- icon --}}
                            <i class="fa-solid fa-moon"></i>
                        </a>
                    </li>
                </ul>{{-- Navbar List END --}}
            </div>{{-- Navigation END --}}

            <div class="menu-controls">
                <div class="menu-hidden text-2xl">
                    <i class="fas fa-bars"></i>
                </div>
            </div>
        </div>{{-- Container END --}}

        {{-- Navigation and Navbar List --}}
        <div class="navigation-mobile">
            <ul class="navbar-mobile-list">
                <li><a href="/">Home</a></li>
                <li><a href="{{ route('blog') }}">Blog</a></li>
                <li><a href="{{ route('music') }}">Music</a></li>
                <li><a href="{{ route('listens') }}">Listens</a></li>
                <li><a href="{{ route('contacts') }}">Contacts</a></li>
                {{-- If Auth --}}
                @auth
                    <li><a href="{{ route('analytics') }}">Analytics</a></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit">Logout</button>
                        </form>
                    </li>
                @endauth
                <li>
                    <a href="#" class="icon-mobile">
                        {{-- icon --}}
                        <i class="fa-solid fa-moon"></i>
                    </a>
                </li>
            </ul>{{-- Navbar List Mobile END --}}

            <div class="cross-hidden text-3xl">
                <i class="fas fa-close"></i>
            </div>
        </div>
    </header>{{-- Header END --}}
    {{-- Main --}}
    <main class="pb-12">
        @yield('content')
    </main>

    {{-- New Banner Component --}}
    @if (session('message'))
        <x-banner color="bg-green-500" message="{{ session('message') }}" />
    @elseif(session('error'))
        <x-banner color="bg-red-500" message="{{ session('error') }}" />
    @endif

    {{-- added a spinner --}}
    <div class="spinner"></div>

    <footer class="footer pt-8">
        <div class="container">
            {{-- footer info --}}
            <div class="footer-info-container flex justify-between items-center">
                <div class="footer-info">
                    <span class="block font-semibold text-sm">Tommaso Venza</span>
                    <span class="block text-sm">&copy; {{ date('Y') }}</span>
                    <span class="block text-sm"><a href="{{ route('privacy') }}">Privacy Policy</a></span>
                </div>

                {{-- Social --}}
                <div class="social">
                    <ul class="footer-social-menu">
                        <li><a href="https://github.com/tommasovenza"><i class="fa-brands fa-github"></i></a></li>
                        <li><a href="https://www.linkedin.com/in/tommasovenza/"><i
                                    class="fa-brands fa-linkedin-in"></i></a></li>
                        <li><a href="https://x.com/tomminoDev"><i class="fa-brands fa-x-twitter"></i></a></li>
                        <li><a href="https://www.facebook.com/tommibommi"><i class="fa-brands fa-facebook-f"></i></a>
                        </li>
                        <li><a href="https://www.instagram.com/tommasovenza/"><i class="fa-brands fa-instagram"></i></a>
                        </li>
                    </ul>
                </div>

            </div>
        </div>
    </footer>
</body>

</html>
