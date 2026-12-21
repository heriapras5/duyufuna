@extends('layouts.admin')
@section('title', 'Tambah Galeri')
@section('page_title', 'Tambah Galeri')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Tambah Galeri" description="Tambahkan foto dokumentasi kegiatan.">
        <form method="POST" action="{{ route('admin.galleries.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-5">
                <x-admin.input name="title" label="Judul" required placeholder="Contoh: Kegiatan Ramadhan 2026" :value="old('title')" />
                <x-admin.summernote name="description" label="Deskripsi" :value="old('description')" />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.image-upload name="image" label="Gambar" required hint="Format: JPG, PNG, WEBP. Maks 2MB." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.galleries.index') }}" submit-label="Simpan" />
        </form>
    </x-admin.form-card>
</div>
@endsection
