@extends('layouts.admin')
@section('title', 'Tambah Testimoni')
@section('page_title', 'Tambah Testimoni')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Tambah Testimoni" description="Tambahkan ulasan pelanggan untuk ditampilkan di website.">
        <form method="POST" action="{{ route('admin.testimonials.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="space-y-5">
                <x-admin.input name="name" label="Nama" :value="old('name')" help="Opsional, boleh dikosongkan bila hanya menampilkan gambar." />
                <x-admin.image-upload name="image" label="Gambar Screenshot Chat WhatsApp" hint="Upload screenshot percakapan WhatsApp sebagai bukti. Format: JPG, PNG, WEBP. Maks 2MB. Gambar otomatis diperkecil menjadi maks. 640px." />
                <x-admin.summernote name="review" label="Isi Testimoni" :value="old('review')" help="Opsional, boleh dikosongkan bila hanya menampilkan gambar." />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="status" label="Tampilkan" :checked="true" help="Tampilkan testimoni ini di halaman publik." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.testimonials.index') }}" submit-label="Simpan" />
        </form>
    </x-admin.form-card>
</div>
@endsection
