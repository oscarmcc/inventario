@props([
    'id' => 'datatable-'.\Illuminate\Support\Str::random(6),
    'ajax' => null,
    'columns' => [],
    'serverSide' => false,
    'pageLength' => 10,
    'showSearch' => false,
    'showLength' => false,
])

<div class="datatable-component" data-dt-id="{{ $id }}" data-ajax="{{ $ajax ?: '' }}" data-columns='@json($columns)' data-server-side="{{ $serverSide ? 1 : 0 }}" data-page-length="{{ $pageLength }}" data-show-search="{{ $showSearch ? 1 : 0 }}" data-show-length="{{ $showLength ? 1 : 0 }}">
    <div class="datatable-filters">
        {{ $slot }}
    </div>
    <div class="overflow-x-auto mt-4">
        <table id="{{ $id }}" class="min-w-full divide-y divide-gray-200">
            <thead></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
