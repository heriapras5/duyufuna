@extends('layouts.admin')
@section('title', 'Traffic')
@section('page_title', 'Traffic')
@section('content')
@php
    $statusList = \App\Models\Customer::STATUSES;
    $statusBadge = [
        'baru' => 'gold',
        'pelanggan' => 'green',
        'dihubungi' => 'ink',
        'konversi' => 'green',
        'batal' => 'red',
    ];
@endphp

<x-admin.search route="admin.traffics.index" placeholder="{{ $type === 'leads' ? 'Cari nama, nomor, layanan...' : 'Cari halaman, menu, kategori, layanan...' }}">
    <x-slot:filters>
        <select name="type" class="admin-input bg-white w-auto">
            <option value="kunjungan" @selected($type === 'kunjungan')>Kunjungan</option>
            <option value="leads" @selected($type === 'leads')>Lead Events</option>
        </select>
        @if($type === 'leads')
        <select name="status" class="admin-input bg-white w-auto">
            <option value="">Semua Status</option>
            @foreach($statusList as $value => $text)
            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $text }}</option>
            @endforeach
        </select>
        @endif
        <select name="device" class="admin-input bg-white max-w-[150px]">
            <option value="">Semua Device</option>
            @foreach($devices as $d)
            <option value="{{ $d }}" @selected(request('device') === $d)>{{ $d }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="admin-input w-auto" title="Dari tanggal">
        <span class="text-xs text-gray-500 -mx-1">·</span>
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="admin-input w-auto" title="Sampai tanggal">
    </x-slot:filters>
    <x-slot:actions>
        @include('admin.partials.export-dropdown', [
            'excelRoute' => route('admin.traffics.export-excel', request()->query()),
            'pdfRoute' => route('admin.traffics.pdf-preview', request()->query()),
        ])
    </x-slot:actions>
</x-admin.search>

@if($type === 'leads')
<x-admin.table>
    <x-slot:head>
        <tr>
            <x-admin.th class="w-10 text-center">No</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Tanggal</x-admin.th>
            <x-admin.th class="min-w-[150px] max-w-[220px]">Halaman</x-admin.th>
            <x-admin.th class="min-w-[150px] max-w-[240px]">Nama</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">No WhatsApp</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Kategori</x-admin.th>
            <x-admin.th class="min-w-[160px] max-w-[240px]">Layanan / Item</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Device</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Status</x-admin.th>
            <x-admin.th class="w-px text-right sticky-col">Aksi</x-admin.th>
        </tr>
    </x-slot:head>
    @forelse($traffics as $t)
    <tr class="border-b border-gray-50 transition">
        <x-admin.td class="text-center text-sm text-gray-500 tabular-nums">{{ $traffics->firstItem() + $loop->index }}</x-admin.td>
        <x-admin.td class="text-[13px] text-gray-600 whitespace-nowrap tabular-nums">{{ $t->created_at->format('d/m/Y H:i') }}</x-admin.td>
        <x-admin.td>
            @php $pageLabel = $t->pageLabel(); $pageUrl = $t->pageUrl(); @endphp
            @if($pageLabel && $pageUrl)
            <a href="{{ $pageUrl }}" target="_blank" rel="noopener" class="block text-[13px] font-medium text-gray-800 hover:text-gold-text-strong truncate max-w-[220px]" title="{{ $pageLabel }}">{{ $pageLabel }}</a>
            @elseif($pageLabel)
            <span class="block text-[13px] text-gray-700 truncate max-w-[220px]" title="{{ $pageLabel }}">{{ $pageLabel }}</span>
            @else
            <span class="text-gray-500 text-sm">-</span>
            @endif
        </x-admin.td>
        <x-admin.td>
            <span class="block font-medium text-gray-900 text-sm truncate max-w-[240px]" title="{{ $t->nama }}">{{ $t->nama }}</span>
        </x-admin.td>
        <x-admin.td><span class="text-[13px] text-gray-600 tabular-nums whitespace-nowrap">{{ $t->no_hp }}</span></x-admin.td>
        <x-admin.td>
            @php $kategori = $t->categoryLabel(); @endphp
            @if($kategori)
            <span class="inline-flex items-center bg-emerald-50 text-dark-green text-[11px] font-semibold px-2.5 py-1 rounded-full" title="{{ $t->contextLabel() }}">{{ $kategori }}</span>
            @else
            <span class="text-gray-500 text-sm">-</span>
            @endif
        </x-admin.td>
        <x-admin.td>
            @php $detail = $t->serviceItemLabel(); @endphp
            @if($detail)
            <span class="block text-[13px] text-gray-600 truncate max-w-[240px]" title="{{ $t->contextLabel() ?: $detail }}">{{ $detail }}</span>
            @else
            <span class="text-gray-500 text-sm">-</span>
            @endif
        </x-admin.td>
        <x-admin.td><span class="text-[13px] text-gray-600 whitespace-nowrap tabular-nums">{{ $t->device ?? '-' }}</span></x-admin.td>
        <x-admin.td>
            @php $statusValue = $t->customer?->status ?: $t->status; @endphp
            <x-admin.badge :color="$statusBadge[$statusValue] ?? 'gray'">
                {{ $statusList[$statusValue] ?? ucfirst((string) $statusValue) }}
            </x-admin.badge>
        </x-admin.td>
        <x-admin.td class="text-right sticky-col">
            <x-admin.actions destroy="admin.traffics.destroy" :params="[$t]" />
        </x-admin.td>
    </tr>
    @empty
    @php
        $isFiltering = collect(['search', 'status', 'device', 'date_from', 'date_to'])->contains(fn($n) => request()->filled($n));
    @endphp
    <x-admin.empty-state :colspan="10" :message="$isFiltering ? 'Data tidak ditemukan.' : 'Belum ada data lead events.'" />
    @endforelse
    <x-slot:footer>
        <div>{{ $traffics->links('vendor.pagination.admin') }}</div>
    </x-slot:footer>
</x-admin.table>
@else
<x-admin.table>
    <x-slot:head>
        <tr>
            <x-admin.th class="w-10 text-center">No</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Waktu</x-admin.th>
            <x-admin.th class="min-w-[160px] max-w-[260px]">Halaman</x-admin.th>
            <x-admin.th class="min-w-[100px] max-w-[160px]">Menu</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Kategori</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">Device</x-admin.th>
            <x-admin.th class="min-w-[180px] max-w-[260px]">Asal Kunjungan</x-admin.th>
            <x-admin.th class="w-px whitespace-nowrap">IP</x-admin.th>
            <x-admin.th class="w-px text-right sticky-col">Aksi</x-admin.th>
        </tr>
    </x-slot:head>
    @forelse($traffics as $t)
    <tr class="border-b border-gray-50 transition">
        <x-admin.td class="text-center text-sm text-gray-500 tabular-nums">{{ $traffics->firstItem() + $loop->index }}</x-admin.td>
        <x-admin.td class="text-[13px] text-gray-600 whitespace-nowrap tabular-nums">{{ $t->created_at->format('d/m/Y H:i') }}</x-admin.td>
        <x-admin.td>
            @php $pageLabel = $t->pageLabel(); $pageUrl = $t->pageUrl(); @endphp
            @if($pageUrl)
            <a href="{{ $pageUrl }}" target="_blank" rel="noopener" class="block text-[13px] font-medium text-gray-800 hover:text-gold-text-strong truncate max-w-[260px]" title="{{ $pageLabel ?: $pageUrl }}">{{ $pageLabel ?: '-' }}</a>
            @else
            <span class="block text-[13px] text-gray-700 truncate max-w-[260px]" title="{{ $pageLabel }}">{{ $pageLabel ?: '-' }}</span>
            @endif
        </x-admin.td>
        <x-admin.td>
            @php $menuGroup = $t->menuGroupLabel(); @endphp
            @if($menuGroup)
            <span class="block text-[13px] text-gray-600 truncate max-w-[160px]" title="{{ $t->contextLabel() ?: $menuGroup }}">{{ $menuGroup }}</span>
            @else
            <span class="text-gray-500 text-sm">-</span>
            @endif
        </x-admin.td>
        <x-admin.td>
            @php $kategori = $t->categoryLabel(); @endphp
            @if($kategori)
            <span class="text-[13px] font-medium text-gray-700 whitespace-nowrap" title="{{ $t->contextLabel() }}">{{ $kategori }}</span>
            @else
            <span class="text-gray-500 text-sm">-</span>
            @endif
        </x-admin.td>
        <x-admin.td><span class="text-[13px] text-gray-600 whitespace-nowrap">{{ $t->device ?? '-' }}</span></x-admin.td>
        <x-admin.td>
            @if($t->referrer)
            <a href="{{ $t->referrer }}" target="_blank" rel="noopener" class="block text-[12px] text-gray-500 hover:text-gold-text-strong truncate max-w-[260px]" title="{{ $t->referrer }}">{{ $t->referrer }}</a>
            @else
            <span class="text-gray-500 text-sm">-</span>
            @endif
        </x-admin.td>
        <x-admin.td><span class="text-[12px] text-gray-500 tabular-nums whitespace-nowrap">{{ $t->ip ?? '-' }}</span></x-admin.td>
        <x-admin.td class="text-right sticky-col">
            <x-admin.actions destroy="admin.traffics.destroy" :params="[$t]" />
        </x-admin.td>
    </tr>
    @empty
    @php
        $isFiltering = collect(['search', 'device', 'date_from', 'date_to'])->contains(fn($n) => request()->filled($n));
    @endphp
    <x-admin.empty-state :colspan="9" :message="$isFiltering ? 'Data tidak ditemukan.' : 'Belum ada kunjungan tercatat.'" />
    @endforelse
    <x-slot:footer>
        <div>{{ $traffics->links('vendor.pagination.admin') }}</div>
    </x-slot:footer>
</x-admin.table>
@endif
@endsection