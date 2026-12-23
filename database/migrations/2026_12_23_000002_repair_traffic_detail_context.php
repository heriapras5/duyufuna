<?php

use App\Models\Customer;
use App\Models\Traffic;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Perbaiki seluruh traffic kunjungan & lead memakai resolver konteks.
        DB::table('traffics')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $traffic = (new Traffic)->newFromBuilder($row);
                    $context = $traffic->resolvedContext();

                    // Lead lama: lengkapi dari data customer bila traffic belum punya konteks.
                    if ($row->is_lead && filled($row->no_hp)) {
                        $customer = DB::table('customers')
                            ->where('no_hp', $row->no_hp)
                            ->orderByDesc('id')
                            ->first();

                        if ($customer) {
                            $fromCustomer = [
                                'category' => $customer->sumber,
                                'service' => $customer->layanan,
                                'item' => $customer->item,
                            ];

                            foreach ($fromCustomer as $field => $value) {
                                if (blank($context[$field]) && filled($value) && !Traffic::isLegacyLabel($value)) {
                                    $context[$field] = trim((string) $value);
                                }
                            }

                            if (blank($context['menu']) && filled($context['category'])) {
                                $context['menu'] = $context['category'];
                            }
                        }
                    }

                    $updates = [];

                    foreach (['menu', 'category', 'service', 'item'] as $field) {
                        $current = $row->{$field};
                        $resolved = $context[$field];

                        if ((blank($current) && blank($resolved))
                            || ($current !== null && $resolved !== null && trim((string) $current) === trim((string) $resolved))) {
                            continue;
                        }

                        if ($current === $resolved) {
                            continue;
                        }

                        $updates[$field] = $resolved;
                    }

                    if ($updates) {
                        DB::table('traffics')->where('id', $row->id)->update($updates);
                    }
                }
            });

        // 2) Perbaiki customer/lead memakai konteks lead traffic terbaru.
        DB::table('customers')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $customer = (new Customer)->newFromBuilder($row);
                    $context = $customer->resolvedContext();

                    $updates = [];

                    foreach (['sumber', 'layanan', 'item'] as $field) {
                        $current = $row->{$field};
                        $resolved = $context[$field];

                        if ($current === $resolved) {
                            continue;
                        }

                        if (blank($current) && blank($resolved)) {
                            continue;
                        }

                        if ($current !== null && $resolved !== null && trim((string) $current) === trim((string) $resolved)) {
                            continue;
                        }

                        $updates[$field] = $resolved;
                    }

                    if ($updates) {
                        DB::table('customers')->where('id', $row->id)->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // Perbaikan konteks data lama tidak perlu dikembalikan.
    }
};
