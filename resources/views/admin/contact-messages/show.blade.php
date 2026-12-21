@extends('layouts.admin')
@section('title', 'Detail Pesan')
@section('page_title', 'Detail Pesan')
@section('content')
@php
    $waUrl = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactMessage->no_hp);
@endphp

<div class="flex items-center justify-between gap-4 mb-6 flex-wrap">
    <a href="{{ route('admin.contact-messages.index') }}" class="btn btn-secondary btn-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/></svg>
        Kembali
    </a>
    <div class="flex items-center gap-2 flex-wrap">
        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            Balas WhatsApp
        </a>
        @if(! $contactMessage->is_read)
        <form method="POST" action="{{ route('admin.contact-messages.read', $contactMessage) }}">
            @csrf @method('PUT')
            <button type="submit" class="btn btn-secondary btn-sm">Tandai Dibaca</button>
        </form>
        @endif
    </div>
</div>

<x-admin.card>
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 break-words">{{ $contactMessage->nama }}</h2>
            <p class="text-sm text-gray-500 mt-1">{{ $contactMessage->created_at->format('d F Y H:i') }}</p>
        </div>
        @if($contactMessage->is_read)
        <span class="inline-flex items-center rounded-full bg-[#DCFCE7] text-[#166534] text-xs font-semibold px-3 py-1">Sudah Dibaca</span>
        @else
        <span class="inline-flex items-center rounded-full bg-[#E5E7EB] text-[#4B5563] text-xs font-semibold px-3 py-1">Belum Dibaca</span>
        @endif
    </div>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5 border-t border-gray-100 pt-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">No WhatsApp</p>
            <p class="mt-1 text-sm text-gray-900">{{ $contactMessage->no_hp }}</p>
        </div>
        @if($contactMessage->email)
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Email</p>
            <p class="mt-1 text-sm text-gray-900 break-all">{{ $contactMessage->email }}</p>
        </div>
        @endif
    </div>

    <div class="mt-6 border-t border-gray-100 pt-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Pesan</p>
        <div class="mt-2 rounded-xl bg-gray-50 border border-gray-100 p-4 text-sm text-gray-800 leading-relaxed whitespace-pre-line">{{ $contactMessage->pesan }}</div>
    </div>

    <div class="mt-6 flex justify-end border-t border-gray-100 pt-5">
        <button type="button" onclick="confirmDelete('{{ route('admin.contact-messages.destroy', $contactMessage) }}')" class="btn btn-danger btn-sm">
            Hapus Pesan
        </button>
    </div>
</x-admin.card>
@endsection
