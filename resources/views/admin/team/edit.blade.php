@extends('layouts.vertical', ['subtitle' => 'Edit Team Member'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Team', 'subtitle' => 'Edit Team Member'])

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Edit {{ $team->name }}</h5>
        </div>
        <div class="card-body">
            @include('admin.team._form', ['member' => $team])
        </div>
    </div>
@endsection
