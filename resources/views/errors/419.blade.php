@extends('errors.layout')
@section('code', '419')
@section('title', 'Session expired')
@section('message', 'For your security, this page timed out. Reload it and try again — nothing was saved.')
@section('actions')<button type="button" onclick="location.reload()">Reload</button>@endsection