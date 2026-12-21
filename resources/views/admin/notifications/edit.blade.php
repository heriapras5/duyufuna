@extends('layouts.admin')
@section('title', 'Edit Notifikasi')
@section('page_title', 'Edit Notifikasi')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Edit Notifikasi" description="Perbarui pesan / notifikasi.">
        <form method="POST" action="{{ route('admin.notifications.update', $notification) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="space-y-5">
                <x-admin.input name="title" label="Judul" required placeholder="Contoh: Pengumuman Libur" :value="$notification->title" />
                <x-admin.textarea name="body" label="Konten" rows="4" placeholder="Isi pesan notifikasi" :value="$notification->body" />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.image-upload name="image" label="Gambar" :existing="$notification->image" hint="Format: JPG, PNG, WEBP. Maks 2MB." />
                </div>
                <x-admin.input name="url" label="URL (opsional)" placeholder="https://…" :value="$notification->url" help="Tautan tujuan saat notifikasi diklik." />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="is_active" label="Aktif" :checked="$notification->is_active" help="Tampilkan notifikasi ini di halaman publik." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.notifications.index') }}" submit-label="Simpan Data" />
        </form>
    </x-admin.form-card>
</div>
@endsection
