@extends('layouts.admin')
@section('title', 'Tambah FAQ')
@section('page_title', 'Tambah FAQ')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Tambah FAQ" description="Buat pertanyaan yang sering ditanyakan pelanggan.">
        <form method="POST" action="{{ route('admin.faqs.store') }}">
            @csrf
            <div class="space-y-5">
                <x-admin.input name="question" label="Pertanyaan" required placeholder="Contoh: Bagaimana cara mendaftar?" :value="old('question')" />
                <x-admin.summernote name="answer" label="Jawaban" :value="old('answer')" required />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="status" label="Aktif" :checked="true" help="Tampilkan FAQ ini di halaman publik." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.faqs.index') }}" submit-label="Simpan" />
        </form>
    </x-admin.form-card>
</div>
@endsection
