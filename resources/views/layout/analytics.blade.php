@extends('layout.app')

@section('title', 'Analytics')

@section('meta_description',
    "your analytics my friend")

@section('canonical', route('analytics'))

@section('content')
    <section class="analytics">
        <ul>
        @forelse ($data as $item)
            <li>{{ $item }}</li>
        @empty
            <p>no data.</p>
        @endforelse
        </ul>
    </section>
@endsection
