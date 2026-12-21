<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rebrand nama situs dari DUYUFUNA menjadi Zafar Group.
     */
    public function up(): void
    {
        $brand = 'Zafar Group';

        DB::table('settings')
            ->whereIn('website_name', ['DUYUFUNA', 'Duyufuna', 'duyufuna'])
            ->update(['website_name' => $brand]);

        foreach (['og_title', 'og_site_name', 'twitter_title'] as $column) {
            DB::table('settings')
                ->whereIn($column, ['DUYUFUNA', 'Duyufuna', 'duyufuna'])
                ->update([$column => $brand]);
        }

        foreach (['greeting_subtitle', 'why_title', 'about_title'] as $column) {
            DB::table('settings')
                ->where($column, 'like', '%DUYUFUNA%')
                ->update([$column => DB::raw("REPLACE($column, 'DUYUFUNA', '$brand')")]);

            DB::table('settings')
                ->where($column, 'like', '%Duyufuna%')
                ->update([$column => DB::raw("REPLACE($column, 'Duyufuna', '$brand')")]);
        }
    }

    public function down(): void
    {
        $brand = 'DUYUFUNA';

        DB::table('settings')
            ->where('website_name', 'Zafar Group')
            ->update(['website_name' => $brand]);
    }
};
