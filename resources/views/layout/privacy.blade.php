@extends('layout.app')

@section('title', 'Privacy Policy | Tommaso Venza')

@section('meta_description',
    'Privacy policy for tommasovenza.com: how contact form data and visit statistics are collected,
    used and stored, and which cookies this site uses.')

@section('canonical', route('privacy'))

@section('content')
    <div class="container pt-10 pb-10 privacy">
        <h1 class="text-3xl mb-4">Privacy Policy</h1>
        <p>This website is operated by <strong>Tommaso Venza</strong> (hereinafter, the “Controller”).</p>

        <h2>Data processed through the contact form</h2>
        <p>When you fill in the contact form, the following data are collected:</p>
        <ul>
            <li>First and last name</li>
            <li>Email address</li>
            <li>Content of your message</li>
            <li>Technical information such as IP address and date/time of the request</li>
        </ul>

        <h2>Visit statistics</h2>
        <p>This website collects visit statistics with its own system, without third-party analytics services and without
            profiling or tracking cookies. For each visit, the following data are saved:</p>
        <ul>
            <li>Page visited and date/time of the visit</li>
            <li>Address of the page you came from (referrer) and utm_source parameter, if present</li>
            <li>Browser language</li>
            <li>Device type, browser and operating system</li>
            <li>Approximate country, region and city, derived from the IP address</li>
            <li>A pseudonymous identifier that changes every day</li>
        </ul>
        <p>Your IP address is not saved in the statistics. It is used only at the time of the request, to estimate the
            location and to calculate the pseudonymous identifier: a hash of IP address, browser information and a value that
            changes every day. For this reason, the identifier does not link visits made on different days.</p>
        <p>Geolocation uses a database stored on this website’s server:
            <a href="https://db-ip.com">IP Geolocation by DB-IP</a>, licensed under <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.</p>

        <h2>Cookies</h2>
        <p>This website uses only technical cookies, necessary for the website and the contact form to work. For this reason,
            your consent is not required:</p>
        <ul>
            <li>Session cookie: keeps your session active while you use the website</li>
            <li>XSRF-TOKEN: protects the forms from requests forged by other websites</li>
        </ul>
        <p>Both expire after 2 hours of inactivity. For security and technical operation, the session data on the server
            include your IP address and browser information; expired sessions are deleted periodically.</p>
        <p>If you change the light/dark theme, your choice is saved only in your browser (local storage).</p>

        <h2>External content</h2>
        <p>The website loads its font from Google Fonts and, on the Listens page, artist and album images from external
            services. To deliver this content, these services receive your IP address and browser information.</p>

        <h2>Purpose of processing</h2>
        <p>The data you send through the contact form are used exclusively to reply to your requests and to manage any
            further communication related to your enquiry.</p>
        <p>Visit data are used exclusively to produce aggregate statistics about the website.</p>

        <h2>Legal basis</h2>
        <p>The legal basis for the processing is the Controller’s legitimate interest in handling contact requests received
            through the website and, where applicable, the execution of pre-contractual measures taken at your request.</p>
        <p>For visit statistics, the legal basis is the Controller’s legitimate interest in understanding how the website is
            used.</p>

        <h2>Processing methods and data retention</h2>
        <p>Data are processed using electronic tools.</p>
        <p>Contact requests and related data are stored for the time strictly necessary to handle your enquiry and, in any
            case, for no longer than 12 months, unless longer retention is required to comply with legal obligations or to
            protect the Controller’s rights.</p>
        <p>Visit data are stored for 12 months and then deleted automatically.</p>

        <h2>Data recipients</h2>
        <p>Your data are not sold or disclosed to third parties for marketing purposes.</p>
        <p>Visit data are not shared with third parties for their own purposes.</p>
        <p>Your data may be processed by service providers strictly necessary for the operation of the website and for email
            services (such as hosting and email providers), acting as data processors on behalf of the Controller.</p>

        <h2>Your rights</h2>
        <p>You can, at any time, request access to your personal data, their rectification or erasure, or the restriction of
            their processing. You can also object to the processing where the legal basis is legitimate interest.</p>
        <p>To exercise your rights, you can contact the Controller at: <a
                href="mailto:tommasovenza@gmail.com">tommasovenza@gmail.com</a></p>
    </div>
@endsection
