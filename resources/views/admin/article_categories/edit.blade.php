@extends('layouts.admin')
@section('title', 'Edit Kategori Artikel')
@section('page_title', 'Edit Kategori Artikel')
@section('content')
<div class="max-w-2xl">
    <x-admin.form-card title="Edit Kategori Artikel" description="Perbarui kategori artikel.">
        <form method="POST" action="{{ route('admin.article_categories.update', $articleCategory) }}">
            @csrf @method('PUT')
            <div class="space-y-5">
                <x-admin.input name="name" label="Nama" required placeholder="Contoh: Berita" :value="$articleCategory->name" />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="status" label="Aktifkan kategori" :checked="$articleCategory->status" />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.article_categories.index') }}" submit-label="Simpan Data" />
        </form>
    </x-admin.form-card>
</div>
@endsection
