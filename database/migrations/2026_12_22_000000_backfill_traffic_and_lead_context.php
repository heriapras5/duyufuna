<?php

use App\Services\TrafficContextResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $resolver = app(TrafficContextResolver::class);

        // 1) Traffic kunjungan: lengkapi konteks menu/kategori/layanan/item dari URL.
        DB::table('traffics')
            ->where('is_lead', false)
            ->where(function ($query) {
                $query->whereIn('route_name', ['detail.show', 'produk.show', 'pages.kontak', 'pages.galeri'])
                    ->orWhereIn('menu', ['Detail Show', 'Produk Show', 'Pages Kontak', 'Galeri'])
                    ->orWhere(function ($routeQuery) {
                        $routeQuery->whereIn('route_name', ['category.show', 'category.service', 'service.detail'])
                            ->where(function ($contextQuery) {
                                $contextQuery->whereNull('menu')
                                    ->orWhereNull('category')
                                    ->orWhere(function ($serviceQuery) {
                                        $serviceQuery->whereIn('route_name', ['category.service', 'service.detail'])
                                            ->whereNull('service');
                                    });
                            });
                    });
            })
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

        // 2) Traffic lead lama: ambil konteks dari data customer dengan no_hp yang sama.
        DB::table('traffics')
            ->where('is_lead', true)
            ->where(function ($query) {
                $query->whereNull('menu')
                    ->orWhereNull('category')
                    ->orWhereIn('menu', ['Detail Show', 'Produk Show']);
            })
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $customer = DB::table('customers')
                        ->where('no_hp', $row->no_hp)
                        ->orderByDesc('id')
                        ->first();

                    if (!$customer) {
                        continue;
                    }

                    $updates = [];
                    if ($customer->sumber) {
                        $updates['menu'] = $customer->sumber;
                        $updates['category'] = $customer->sumber;
                    }
                    if ($customer->layanan) {
                        $updates['service'] = $customer->layanan;
                    }
                    if ($customer->item) {
                        $updates['item'] = $customer->item;
                    }

                    if ($updates) {
                        DB::table('traffics')->where('id', $row->id)->update($updates);
                    }
                }
            });

        // 3) Customer/lead lama: lengkapi kategori, layanan, dan item dari traffic lead terkait.
        DB::table('customers')
            ->where(function ($query) {
                $query->whereNull('sumber')
                    ->orWhere('sumber', '')
                    ->orWhereNull('layanan')
                    ->orWhere('layanan', '')
                    ->orWhereNull('item')
                    ->orWhere('item', '')
                    ->orWhereIn('sumber', ['Detail Show', 'Produk Show']);
            })
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $customer) {
                    $traffic = DB::table('traffics')
                        ->where('is_lead', true)
                        ->where('no_hp', $customer->no_hp)
                        ->orderByDesc('id')
                        ->first();

                    if (!$traffic) {
                        continue;
                    }

                    $updates = [];

                    if ((empty($customer->sumber) || in_array($customer->sumber, ['Detail Show', 'Produk Show'], true)) && $traffic->category) {
                        $updates['sumber'] = $traffic->category;
                    }
                    if (empty($customer->layanan) && $traffic->service) {
                        $updates['layanan'] = $traffic->service;
                    }
                    if (empty($customer->item) && $traffic->item) {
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
        // Backfill data lama tidak perlu dikembalikan.
    }
};
