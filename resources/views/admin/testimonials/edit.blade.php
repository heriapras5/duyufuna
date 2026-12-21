@extends('layouts.admin')
@section('title', 'Edit Testimoni')
@section('page_title', 'Edit Testimoni')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Edit Testimoni" description="Perbarui ulasan pelanggan.">
        <form method="POST" action="{{ route('admin.testimonials.update', $testimonial) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="space-y-5">
                <x-admin.input name="name" label="Nama" :value="$testimonial->name" help="Opsional, boleh dikosongkan bila hanya menampilkan gambar." />
                <x-admin.image-upload name="image" label="Gambar Screenshot Chat WhatsApp" :existing="$testimonial->image" hint="Upload screenshot percakapan WhatsApp sebagai bukti. Format: JPG, PNG, WEBP. Maks 2MB. Gambar otomatis diperkecil menjadi maks. 640px." />
                <x-admin.summernote name="review" label="Isi Testimoni" :value="$testimonial->review" help="Opsional, boleh dikosongkan bila hanya menampilkan gambar." />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="status" label="Tampilkan" :checked="$testimonial->status" help="Tampilkan testimoni ini di halaman publik." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.testimonials.index') }}" submit-label="Simpan Data" />
        </form>
    </x-admin.form-card>
</div>
@endsection
