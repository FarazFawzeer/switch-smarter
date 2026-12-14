<div class="row">
    <div class="col-12">
        <div class="page-title-box">
            <h4 class="mb-0">{{ $subtitle}} </h4>
            <div class="d-flex align-items-center gap-3">
                @if (! empty($export))
                    {{-- the list as on screen (same filters), every page of it, as an Excel file --}}
                    <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx', 'page' => null]) }}" class="btn btn-sm ss-export-btn"
                        title="Download this list (with the current filters) as an Excel file">
                        <x-ui-icon name="download" size="15" stroke="2.2" /> Export
                    </a>
                @endif
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="javascript: void(0);">{{ $title}} </a></li>
                    @if (trim($subtitle) !== trim($title))
                        <li class="breadcrumb-item active">{{ $subtitle}} </li>
                    @endif
                </ol>
            </div>
        </div>
    </div>
</div>
