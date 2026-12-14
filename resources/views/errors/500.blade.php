@extends('errors.layout')
@section('code', '500')
@section('title', 'Something went wrong')
@section('message', 'We couldn’t finish that. Please try again in a moment. If it keeps happening, tell your administrator.')
@section('actions')<button type="button" class="light" onclick="location.reload()">Try again</button><a href="{{ url('/') }}">Home</a>@endsection