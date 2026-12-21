@extends('layouts.admin')
@section('title', 'Tambah Banner')
@section('page_title', 'Tambah Banner')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Tambah Banner" description="Tambahkan gambar untuk slider di halaman beranda.">
        <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-5">
                <x-admin.input name="title" label="Judul" placeholder="Contoh: Pembukaan Cabang Baru" :value="old('title')" />
                <x-admin.textarea name="subtitle" label="Sub Judul" rows="2" placeholder="Satu kalimat penguat" :value="old('subtitle')" />
                <x-admin.input name="sort" label="Urutan" type="number" min="0" placeholder="0" :value="old('sort')"
                    help="Semakin kecil angkanya, semakin awal banner tampil di slider." />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.image-upload name="image" label="Gambar" required hint="Gambar tampil penuh tanpa crop, bebas rasio, disarankan landscape. Format: JPG, PNG, WEBP. Maks 10MB." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.banners.index') }}" submit-label="Simpan" />
        </form>
    </x-admin.form-card>
</div>
@endsection
