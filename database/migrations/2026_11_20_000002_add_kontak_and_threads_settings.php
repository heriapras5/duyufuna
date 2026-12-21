<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah field CMS halaman Kontak, tautan Threads, dan rapikan konten
     * Tentang Kami agar siap diedit dengan editor Summernote.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('social_threads')->nullable()->after('social_tiktok');

            $table->string('kontak_title')->nullable()->after('address');
            $table->text('kontak_subtitle')->nullable()->after('kontak_title');
            $table->text('kontak_address')->nullable()->after('kontak_subtitle');
            $table->string('kontak_wa_konsultan')->nullable()->after('kontak_address');
            $table->string('kontak_wa_keagenan')->nullable()->after('kontak_wa_konsultan');
            $table->text('kontak_maps_embed')->nullable()->after('kontak_wa_keagenan');
        });

        $setting = DB::table('settings')->first();
        if (! $setting) {
            return;
        }

        $updates = [];

        $updates['social_threads'] = $setting->social_threads
            ?: 'https://www.threads.com/@zafargroup.id';

        $updates['kontak_title'] = $setting->kontak_title
            ?: 'Hubungi Kami';

        $updates['kontak_subtitle'] = $setting->kontak_subtitle
            ?: 'Kami siap membantu kebutuhan perjalanan umroh dan haji Anda. Silakan kirim pesan atau hubungi kami langsung melalui kontak di bawah ini.';

        $updates['kontak_address'] = $setting->kontak_address
            ?: 'Legalize IDN, Jl. Wolter Monginsidi No.107A, RT.6/RW.6, Rw. Bar., Kec. Kby. Baru, Kota Jakarta Selatan, DKI Jakarta 12170';

        $updates['kontak_wa_konsultan'] = $setting->kontak_wa_konsultan ?: '6282326140497';
        $updates['kontak_wa_keagenan'] = $setting->kontak_wa_keagenan ?: '6282326140507';

        $updates['kontak_maps_embed'] = $setting->kontak_maps_embed
            ?: 'https://www.google.com/maps?q=Legalize%20IDN%2C%20Jl.%20Wolter%20Monginsidi%20No.107A%2C%20Jakarta&output=embed';

        $hasHtml = static function (?string $value): bool {
            return is_string($value) && preg_match('/<[a-z][^>]*>/i', $value) === 1;
        };

        // Deskripsi: paragraf per blok kosong.
        $intro = trim((string) ($setting->about_intro ?? ''));
        if ($intro !== '' && ! $hasHtml($intro)) {
            $paragraphs = preg_split('/\R{2,}/u', $intro) ?: [];
            $html = '';
            foreach ($paragraphs as $paragraph) {
                $paragraph = trim($paragraph);
                if ($paragraph === '') {
                    continue;
                }
                $html .= '<p>' . nl2br(e($paragraph), false) . '</p>';
            }
            $updates['about_intro'] = $html !== '' ? $html : null;
        }

        // Visi: satu paragraf.
        $vision = trim((string) ($setting->about_vision ?? ''));
        if ($vision !== '' && ! $hasHtml($vision)) {
            $updates['about_vision'] = '<p>' . nl2br(e($vision), false) . '</p>';
        }

        // Misi: daftar bernomor.
        $mission = trim((string) ($setting->about_mission ?? ''));
        if ($mission !== '' && ! $hasHtml($mission)) {
            $items = [];
            foreach (preg_split('/\R/u', $mission) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $line = preg_replace('/^\s*\d+[.)]\s*/u', '', $line) ?? $line;
                $items[] = '<li>' . e($line) . '</li>';
            }
            $updates['about_mission'] = $items ? '<ol>' . implode('', $items) . '</ol>' : null;
        }

        DB::table('settings')->where('id', $setting->id)->update($updates);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'social_threads',
                'kontak_title',
                'kontak_subtitle',
                'kontak_address',
                'kontak_wa_konsultan',
                'kontak_wa_keagenan',
                'kontak_maps_embed',
            ]);
        });
    }
};
