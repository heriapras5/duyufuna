<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->text('about_intro')->nullable()->after('about_body');
            $table->text('about_vision')->nullable()->after('about_intro');
            $table->text('about_mission')->nullable()->after('about_vision');
        });

        $setting = DB::table('settings')->first();
        if (! $setting) {
            return;
        }

        $clean = function (?string $value): ?string {
            if ($value === null) {
                return null;
            }
            $value = strip_tags($value);
            $value = preg_replace('/\s+/u', ' ', $value);
            $value = trim($value);
            $value = preg_replace('/\s+\?$/u', '?', $value);
            return $value;
        };

        $updates = [
            'why_title' => $clean($setting->why_title),
            'testimonial_title' => $clean($setting->testimonial_title),
            'testimoni_page_title' => $clean($setting->testimoni_page_title),
        ];

        $body = trim((string) ($setting->about_body ?? ''));
        if ($body !== '') {
            $intro = $body;
            $vision = null;
            $mission = null;

            if (preg_match('/\#{1,6}\s*Visi[^\n]*(?:\R|$)/iu', $body, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[0][1];
                $intro = trim(substr($body, 0, $pos));
                $afterVisi = substr($body, $pos + strlen($m[0][0]));

                if (preg_match('/\#{1,6}\s*Misi[^\n]*(?:\R|$)/iu', $afterVisi, $m2, PREG_OFFSET_CAPTURE)) {
                    $pos2 = $m2[0][1];
                    $vision = trim(substr($afterVisi, 0, $pos2));
                    $mission = trim(substr($afterVisi, $pos2 + strlen($m2[0][0])));
                } else {
                    $vision = trim($afterVisi);
                }
            }

            $updates['about_intro'] = $intro !== '' ? $intro : null;
            $updates['about_vision'] = $vision !== '' ? $vision : null;
            $updates['about_mission'] = $mission !== '' ? $mission : null;
        }

        DB::table('settings')->where('id', $setting->id)->update($updates);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['about_intro', 'about_vision', 'about_mission']);
        });
    }
};
