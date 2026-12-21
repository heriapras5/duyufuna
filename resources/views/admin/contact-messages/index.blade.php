@extends('layouts.admin')
@section('title', 'Pesan Masuk')
@section('page_title', 'Pesan Masuk')
@section('content')

<x-admin.search route="admin.contact-messages.index" placeholder="Cari nama, nomor, atau pesan...">
    <x-slot:filters>
        <select name="status" class="admin-input bg-white w-auto">
            <option value="">Semua Status</option>
            <option value="unread" @selected(request('status') === 'unread')>Belum Dibaca</option>
            <option value="read" @selected(request('status') === 'read')>Sudah Dibaca</option>
        </select>
    </x-slot:filters>
</x-admin.search>

<x-admin.table>
    <x-slot:head>
        <tr>
            <x-admin.th class="w-10 text-center">No</x-admin.th>
            <x-admin.th>Tanggal</x-admin.th>
            <x-admin.th>Nama</x-admin.th>
            <x-admin.th>No WhatsApp</x-admin.th>
            <x-admin.th>Pesan</x-admin.th>
            <x-admin.th>Status</x-admin.th>
            <x-admin.th class="text-center min-w-[110px]">Aksi</x-admin.th>
        </tr>
    </x-slot:head>
    @forelse($messages as $m)
    <tr class="border-b border-gray-50 transition {{ $m->is_read ? '' : 'bg-[#FFFDF7]' }}">
        <x-admin.td class="text-center text-sm text-gray-500 tabular-nums">{{ $messages->firstItem() + $loop->index }}</x-admin.td>
        <x-admin.td class="text-[13px] text-gray-600 whitespace-nowrap tabular-nums">{{ $m->created_at->format('d/m/Y H:i') }}</x-admin.td>
        <x-admin.td>
            <span class="font-medium text-gray-900 text-sm block truncate">{{ $m->nama }}</span>
            @if($m->email)
            <span class="text-xs text-gray-500 block truncate">{{ $m->email }}</span>
            @endif
        </x-admin.td>
        <x-admin.td><span class="text-[13px] text-gray-600 tabular-nums whitespace-nowrap">{{ $m->no_hp }}</span></x-admin.td>
        <x-admin.td>
            <span class="block max-w-[320px] text-[13px] text-gray-600 truncate" title="{{ $m->pesan }}">{{ $m->pesan }}</span>
        </x-admin.td>
        <x-admin.td>
            @if($m->is_read)
            <span class="inline-flex items-center rounded-full bg-[#DCFCE7] text-[#166534] text-[11px] font-semibold px-2.5 py-1">Sudah Dibaca</span>
            @else
            <span class="inline-flex items-center rounded-full bg-[#E5E7EB] text-[#4B5563] text-[11px] font-semibold px-2.5 py-1">Belum Dibaca</span>
            @endif
        </x-admin.td>
        <x-admin.td class="text-right">
            <x-admin.actions show="admin.contact-messages.show" destroy="admin.contact-messages.destroy" :params="[$m]" />
        </x-admin.td>
    </tr>
    @empty
    <x-admin.empty-state :colspan="7" :message="request()->filled('search') || request()->filled('status') ? 'Data tidak ditemukan.' : 'Belum ada pesan masuk.'" />
    @endforelse
    <x-slot:footer>
        @if($messages->hasPages())
        <div>{{ $messages->links('vendor.pagination.admin') }}</div>
        @endif
    </x-slot:footer>
</x-admin.table>
@endsection
