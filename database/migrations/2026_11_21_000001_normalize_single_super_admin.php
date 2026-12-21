<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbaikan data: pastikan hanya SATU akun ber-role super_admin.
 *
 * Kebijakan: Super Admin berdiri sendiri (id = 1, superadmin@duyufuna.com).
 * Semua baris super_admin selain id=1 diturunkan menjadi 'admin' agar
 * riwayat data tetap utuh dan tidak hilang.
 *
 * Migration ini idempoten: aman dijalankan ulang; baris id=1 tidak disentuh
 * sehingga tetap ber-role super_admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Pertahankan id=1 sebagai satu-satunya Super Admin.
        DB::statement(
            "UPDATE users SET role = 'admin' WHERE role = 'super_admin' AND id <> 1"
        );
    }

    public function down(): void
    {
        // Pengembalian (rollback) tidak dilakukan dengan aman karena
        // id asli tidak bisa dipastikan; migration bersifat perbaikan
        // data sekali jalan.
    }
};
