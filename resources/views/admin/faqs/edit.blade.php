@extends('layouts.admin')
@section('title', 'Edit FAQ')
@section('page_title', 'Edit FAQ')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Edit FAQ" description="Perbarui pertanyaan yang sering ditanyakan pelanggan.">
        <form method="POST" action="{{ route('admin.faqs.update', $faq) }}">
            @csrf @method('PUT')
            <div class="space-y-5">
                <x-admin.input name="question" label="Pertanyaan" required placeholder="Contoh: Bagaimana cara mendaftar?" :value="$faq->question" />
                <x-admin.summernote name="answer" label="Jawaban" :value="$faq->answer" required />
                <div class="border-t border-gray-100 pt-4">
                    <x-admin.switch name="status" label="Aktif" :checked="$faq->status" help="Tampilkan FAQ ini di halaman publik." />
                </div>
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.faqs.index') }}" submit-label="Simpan Data" />
        </form>
    </x-admin.form-card>
</div>
@endsection
