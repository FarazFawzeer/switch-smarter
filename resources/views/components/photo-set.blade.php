@props(['photos' => [], 'alt' => 'Photo'])
{{-- One or more photos: the first shown large, the rest as a tidy grid of thumbnails. Small copies load in the page; each opens full size. --}}
@php $photos = array_values(array_filter((array) $photos)); @endphp
@if (count($photos))
    <div {{ $attributes->merge(['class' => 'photo-set']) }}>
        @foreach ($photos as $i => $path)
            <a href="{{ storage_asset($path) }}" target="_blank" rel="noopener" class="photo-set-item {{ $i === 0 ? 'is-main' : '' }}">
                <img src="{{ storage_asset($path, $i === 0 ? 800 : 400) }}" alt="{{ $alt }} {{ $i + 1 }}" loading="lazy" decoding="async">
            </a>
        @endforeach
        @if (count($photos) > 1)
            <span class="photo-set-count">{{ count($photos) }} photos</span>
        @endif
    </div>
    @once
        <style>
            .photo-set { position: relative; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
            .photo-set-item { display: block; aspect-ratio: 1; overflow: hidden; border-radius: 10px; background: var(--ui-raised, #f2f2f2); border: 1px solid var(--ui-border, rgba(0,0,0,.08)); }
            .photo-set-item.is-main { grid-column: 1 / -1; aspect-ratio: auto; max-height: 260px; }
            .photo-set-item img { display: block; width: 100%; height: 100%; object-fit: cover; transition: transform .2s ease; }
            .photo-set-item.is-main img { max-height: 260px; }
            .photo-set-item:hover img { transform: scale(1.03); }
            .photo-set-count { position: absolute; top: 8px; right: 8px; padding: 3px 9px; border-radius: 99px; font-size: 11px; font-weight: 600;
                background: rgba(20, 20, 24, .62); color: #fff; backdrop-filter: blur(4px); pointer-events: none; }
        </style>
    @endonce
@endif
