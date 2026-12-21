<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClearLeadAndTrafficDataSeeder extends Seeder
{
    /**
     * Hapus semua data lead dan traffic.
     *
     * Jalankan:
     *   php artisan db:seed --class=ClearLeadAndTrafficDataSeeder
     *
     * Urutan penting: hapus riwayat status lebih dulu karena
     * ada foreign key ke customers.
     */
    public function run(): void
    {
        DB::table('customer_status_histories')->delete();
        DB::table('customers')->delete();
        DB::table('traffics')->delete();

        $this->command->info('Semua data lead dan traffic berhasil dihapus.');
    }
}
