@extends('layouts.admin')
@section('title', 'Tambah Kategori Artikel')
@section('page_title', 'Tambah Kategori Artikel')
@section('content')
<div class="max-w-2xl">
    <x-admin.form-card title="Tambah Kategori Artikel" description="Buat kategori untuk mengelompokkan artikel.">
        <form method="POST" action="{{ route('admin.article_categories.store') }}">
            @csrf
            <div class="space-y-5">
                <x-admin.input name="name" label="Nama" required placeholder="Contoh: Berita" :value="old('name')" />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="status" label="Aktifkan kategori" :checked="true" />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.article_categories.index') }}" submit-label="Simpan" />
        </form>
    </x-admin.form-card>
</div>
@endsection
