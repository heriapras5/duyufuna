<?php
/**
 * Perbaikan data produksi: pastikan HANYA id=1 ber-role super_admin.
 *
 * Cara pakai di server produksi (public_html/):
 *   php fix_super_admin.php
 *
 * Efek: semua baris users.role='super_admin' selain id=1
 *       diturunkan menjadi 'admin'. Idempoten, aman dijalankan ulang.
 *       id=1 tidak pernah disentuh.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "== SEBELUM ==" . PHP_EOL;
foreach (DB::table('users')->where('role', 'super_admin')->get(['id','name','username','email']) as $u) {
    echo $u->id . ' | ' . $u->name . ' | ' . $u->username . ' | ' . $u->email . PHP_EOL;
}

$affected = DB::table('users')
    ->where('role', 'super_admin')
    ->where('id', '!=', 1)
    ->update(['role' => 'admin', 'updated_at' => now()]);

echo PHP_EOL . "Diturunkan role -> admin: $affected akun" . PHP_EOL;

echo PHP_EOL . "== SESUDAH ==" . PHP_EOL;
foreach (DB::table('users')->where('role', 'super_admin')->get(['id','name','username','email']) as $u) {
    echo $u->id . ' | ' . $u->name . ' | ' . $u->username . ' | ' . $u->email . PHP_EOL;
}

echo PHP_EOL . "Selesai. Jalankan: php artisan cache:clear" . PHP_EOL;
