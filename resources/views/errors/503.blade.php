@extends('errors.layout')
@section('code', '503')
@section('title', 'Back in a moment')
@section('message', 'SWITCH is being updated. This usually takes less than a minute.')
@section('actions')<button type="button" onclick="location.reload()">Try again</button>@endsection