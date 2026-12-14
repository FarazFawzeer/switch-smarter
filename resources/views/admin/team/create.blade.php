@extends('layouts.vertical', ['subtitle' => 'New Team Member'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Team', 'subtitle' => 'New Team Member'])

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">New Team Member</h5>
        </div>
        <div class="card-body">
            @include('admin.team._form', ['member' => null])
        </div>
    </div>
@endsection
