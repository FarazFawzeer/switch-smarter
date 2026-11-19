@extends('layouts.vertical', ['subtitle' => 'Team Create'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Team', 'subtitle' => 'Create'])

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">New Team Member</h5>
        </div>
        <div class="card-body">
            @include('admin.team._form', ['member' => null])
        </div>
    </div>
@endsection
