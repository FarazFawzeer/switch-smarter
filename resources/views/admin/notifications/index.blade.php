@extends('layouts.vertical', ['subtitle' => 'Notifications'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Account', 'subtitle' => 'Notifications'])

    <style>
        .nt-card { border: none; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,42,67,0.06); }
        .nt-row { display: flex; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--ss-border, #eef0f4); text-decoration: none; color: inherit; }
        .nt-row:last-child { border-bottom: 0; }
        .nt-row:hover { background: var(--ss-surface-2, #F5F7FA); }
        .nt-row.unread { background: color-mix(in srgb, var(--ss-primary, #2E5AAC) 5%, transparent); }
        .nt-ic { width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: var(--c); background: color-mix(in srgb, var(--c) 14%, transparent); }
        .nt-title { font-weight: 600; color: var(--ss-text, #16233b); }
        .nt-body { font-size: 13px; color: var(--ss-text-2, #3c4655); }
        .nt-time { font-size: 12px; color: var(--ss-muted, #8792a2); }
    </style>

    <div class="d-flex justify-content-end mb-2">
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                @csrf
                <button class="btn btn-sm btn-outline-primary">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card nt-card">
        @forelse ($notifications as $note)
            @php $nd = $note->data; @endphp
            <a href="{{ route('admin.notifications.open', $note->id) }}" class="nt-row {{ $note->read_at ? '' : 'unread' }}">
                <span class="nt-ic" style="--c: {{ ($nd['kind'] ?? '') === 'project' ? '#2E6BD8' : '#1E9E74' }};"><x-ui-icon :name="$nd['icon'] ?? 'bell'" size="18" /></span>
                <span class="min-w-0">
                    <span class="nt-title d-block">{{ $nd['title'] ?? 'Notification' }}</span>
                    <span class="nt-body d-block">{{ $nd['body'] ?? '' }}</span>
                    <span class="nt-time">{{ $note->created_at->format('d M Y, h:i A') }} · {{ $note->created_at->diffForHumans() }}</span>
                </span>
            </a>
        @empty
            <div class="text-center text-muted py-5"><x-ui-icon name="bell" size="30" /><div class="mt-2">No notifications yet.</div></div>
        @endforelse
    </div>
    <div class="d-flex justify-content-end mt-2">{{ $notifications->links() }}</div>
@endsection
