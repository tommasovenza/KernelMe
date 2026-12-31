@extends('layout.app')

@section('title', 'Analytics | Tommaso Venza')

@section('meta_description', 'Private page with the visits of this site.')

{{-- Private page: no indexing and no canonical --}}
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="container pb-10 analytics">
        <div class="analytics-heading flex justify-between items-center gap-4">
            <h1 class="text-3xl">Analytics</h1>

            {{-- Period --}}
            <div class="analytics-periods flex gap-4">
                @foreach ($periods as $period)
                    <a href="{{ route('analytics', ['days' => $period]) }}"
                        @if ($period === $days) aria-current="page" @endif
                        class="rounded-md bg-blue-500 px-3.5 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-blue-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500 cursor-pointer">
                        {{ $period }} days
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Main Numbers --}}
        <div class="analytics-summary mt-8">
            <div class="analytics-card">
                <span class="block text-sm">Visits</span>
                <strong class="block text-2xl">{{ $summary['visits'] }}</strong>
            </div>
            <div class="analytics-card">
                <span class="block text-sm">Unique visitors</span>
                <strong class="block text-2xl">{{ $summary['visitors'] }}</strong>
                <span class="block text-sm">counted once per day</span>
            </div>
            <div class="analytics-card">
                <span class="block text-sm">Top page</span>
                <strong class="block text-2xl">{{ $pages->first()->label ?? '-' }}</strong>
            </div>
            <div class="analytics-card">
                <span class="block text-sm">Top country</span>
                <strong class="block text-2xl">{{ $countries->first()->label ?? '-' }}</strong>
            </div>
        </div>

        {{-- Visits per Day --}}
        <div class="analytics-days mt-8">
            <h2 class="text-xl font-semibold mb-2">Visits per day</h2>
            <span class="block text-sm">Busiest day: {{ $visitsPerDay->max() }}</span>
            <ul class="analytics-chart">
                @foreach ($visitsPerDay as $day => $visits)
                    <li title="{{ date('M d, Y', strtotime($day)) }}: {{ $visits }}">
                        <span class="sr-only">{{ date('M d, Y', strtotime($day)) }}: {{ $visits }}</span>
                        <div class="analytics-chart-bar"
                            style="height: {{ round(($visits / max($visitsPerDay->max(), 1)) * 100, 1) }}%"></div>
                    </li>
                @endforeach
            </ul>
            <div class="flex justify-between text-sm">
                <span>{{ date('M d, Y', strtotime($visitsPerDay->keys()->first())) }}</span>
                <span>{{ date('M d, Y', strtotime($visitsPerDay->keys()->last())) }}</span>
            </div>
        </div>

        {{-- Rankings --}}
        <div class="analytics-rankings mt-8">
            <x-ranking title="Pages" :rows="$pages" />
            <x-ranking title="Referrers" :rows="$referrers" />
            <x-ranking title="UTM sources" :rows="$utmSources" />
            <x-ranking title="Countries" :rows="$countries" />
            <x-ranking title="Devices" :rows="$devices" />
            <x-ranking title="Browsers" :rows="$browsers" />
        </div>
    </div>
@endsection
