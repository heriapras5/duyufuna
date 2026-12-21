@extends('layouts.admin')
@section('title', 'Tambah Pengguna')
@section('page_title', 'Tambah Pengguna')
@section('content')
<div class="max-w-2xl mx-auto">
    <x-admin.form-card title="Tambah Pengguna" description="Daftarkan akun Admin baru untuk mengelola website.">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-admin.input name="name" label="Nama" required placeholder="Contoh: Admin Website" :value="old('name')" />
                    <x-admin.input name="username" label="Username" required placeholder="contoh: admin01" :value="old('username')" />
                </div>
                <x-admin.input name="email" label="Email" type="email" required placeholder="nama@contoh.com" :value="old('email')" />
                {{-- Role dipaksakan 'admin': Super Admin berdiri sendiri dan tidak dibuat lewat form ini. --}}
                <input type="hidden" name="role" value="admin">
                <x-admin.input name="password" label="Password" type="password" required help="Gunakan kombinasi huruf dan angka. Minimal 8 karakter." />
            </div>
            <x-admin.form-actions cancel-url="{{ route('admin.users.index') }}" submit-label="Simpan" />
        </form>
    </x-admin.form-card>
</div>
@endsection
