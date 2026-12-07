@extends('layouts.app')

@section('title', $ticket->name)

@section('content')
    <h1>{{ $ticket->name }}</h1>
    <p><span class="topic">{{ $ticket->topic }}</span></p>
    <p>{{ $ticket->description }}</p>
    <p>Asked {{ $ticket->created_at->diffForHumans() }}</p>

    <p><a href="/tickets">← Back to the queue</a></p>
@endsection
