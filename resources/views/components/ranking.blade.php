@props(['title', 'rows'])

<div class="ranking">
    <h2 class="text-xl font-semibold mb-2">{{ $title }}</h2>
    <ul>
        @forelse ($rows as $row)
            <li>
                <div class="ranking-text flex justify-between gap-4 text-sm">
                    <span class="ranking-label">{{ $row->label }}</span>
                    <span>{{ $row->visits }}</span>
                </div>
                {{-- Bar proportional to the first row --}}
                <div class="ranking-bar" style="width: {{ round(($row->visits / $rows->first()->visits) * 100, 1) }}%"></div>
            </li>
        @empty
            <li class="text-sm">No data.</li>
        @endforelse
    </ul>
</div>
