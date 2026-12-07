@extends('layouts.app')

@section('title', 'Queue')

@section('content')
    <h1>Help queue</h1>
    <nav class="filters">
        <a href="{{ route('tickets.index') }}" @class(['active' => $currentTopic === null])>All</a>
        @foreach ($topics as $topic)
            <a href="{{ route('tickets.index', ['topic' => $topic]) }}" @class(['active' => $currentTopic === $topic])>{{ $topic }}</a>
        @endforeach
    </nav>

    <p>{{ $tickets->count() }} waiting{{ $currentTopic ? ' for '.$currentTopic : '' }}</p>

    @forelse ($tickets as $ticket)
        <article class="ticket">
            <strong>{{ $loop->iteration }}. {{ $ticket->name }}</strong>
            <span class="topic">{{ $ticket->topic }}</span>
            <p>{{ $ticket->description }}</p>
            <a href="{{ route('tickets.show', $ticket) }}">Details</a>
        </article>
    @empty
        <p>Nobody is waiting.</p>
    @endforelse
@endsection
