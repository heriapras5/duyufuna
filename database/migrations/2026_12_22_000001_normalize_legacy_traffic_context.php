<?php

use App\Models\Traffic;
use App\Services\TrafficContextResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $resolver = app(TrafficContextResolver::class);
        $legacyLabels = array_keys(Traffic::LEGACY_MENU_LABELS);

        // 1) Traffic kunjungan: hitung ulang konteks dari URL agar label teknis lama
        //    (Detail Show, Pages Kontak, Galeri, dll) tergantikan label yang benar.
        DB::table('traffics')
            ->where('is_lead', false)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($resolver) {
                foreach ($rows as $row) {
                    $context = $resolver->resolveUrl($row->url);
                    $updates = [];

                    foreach (['menu', 'category', 'service', 'item'] as $field) {
                        if ($context[$field] !== null && $row->{$field} !== $context[$field]) {
                            $updates[$field] = $context[$field];
                        }
                    }

                    if ($updates) {
                        DB::table('traffics')->where('id', $row->id)->update($updates);
                    }
                }
            });

        // 2) Traffic lead: lengkapi konteks dari data customer dengan no_hp yang sama.
        DB::table('traffics')
            ->where('is_lead', true)
            ->where(function ($query) use ($legacyLabels) {
                $query->whereNull('menu')
                    ->orWhere('menu', '')
                    ->orWhereIn('menu', $legacyLabels);
            })
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($legacyLabels) {
                $legacyLower = array_map('strtolower', $legacyLabels);

                foreach ($rows as $row) {
                    $customer = DB::table('customers')
                        ->where('no_hp', $row->no_hp)
                        ->orderByDesc('id')
                        ->first();

                    if (!$customer) {
                        continue;
                    }

                    $updates = [];
                    $isLegacyMenu = in_array(strtolower(trim((string) $row->menu)), $legacyLower, true);

                    if (($row->menu === null || $row->menu === '' || $isLegacyMenu) && $customer->sumber) {
                        $updates['menu'] = $customer->sumber;
                    }
                    if (($row->category === null || $row->category === '' || $isLegacyMenu) && $customer->sumber) {
                        $updates['category'] = $customer->sumber;
                    }
                    if (($row->service === null || $row->service === '') && $customer->layanan) {
                        $updates['service'] = $customer->layanan;
                    }
                    if (($row->item === null || $row->item === '') && $customer->item) {
                        $updates['item'] = $customer->item;
                    }

                    if ($updates) {
                        DB::table('traffics')->where('id', $row->id)->update($updates);
                    }
                }
            });

        // 3) Customer/lead lama: bersihkan label teknis dan lengkapi dari traffic lead.
        DB::table('customers')
            ->whereRaw('LOWER(sumber) IN (' . implode(',', array_fill(0, count($legacyLabels), '?')) . ')', array_map('strtolower', $legacyLabels))
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($legacyLabels) {
                $legacyLower = array_map('strtolower', $legacyLabels);

                foreach ($rows as $customer) {
                    $lower = strtolower(trim((string) $customer->sumber));
                    $traffic = DB::table('traffics')
                        ->where('is_lead', true)
                        ->where('no_hp', $customer->no_hp)
                        ->orderByDesc('id')
                        ->first();

                    $updates = [];

                    if ($traffic && $traffic->category) {
                        $updates['sumber'] = $traffic->category;
                    } elseif (in_array($lower, ['pages kontak', 'page kontak', 'halaman kontak'], true)) {
                        $updates['sumber'] = 'Kontak';
                    } elseif (in_array($lower, ['pages galeri', 'galeri'], true)) {
                        $updates['sumber'] = 'Galeri Layanan';
                    } else {
                        foreach (Traffic::LEGACY_MENU_LABELS as $legacy => $label) {
                            if (strtolower($legacy) === $lower) {
                                $updates['sumber'] = $label;
                                break;
                            }
                        }
                    }

                    if ($traffic && !$customer->layanan && $traffic->service) {
                        $updates['layanan'] = $traffic->service;
                    }
                    if ($traffic && !$customer->item && $traffic->item) {
                        $updates['item'] = $traffic->item;
                    }

                    if ($updates) {
                        DB::table('customers')->where('id', $customer->id)->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // Normalisasi data lama tidak perlu dikembalikan.
    }
};
