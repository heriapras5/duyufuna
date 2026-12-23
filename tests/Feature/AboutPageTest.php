<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_does_not_render_duplicate_title(): void
    {
        Setting::create([
            'website_name' => 'Zafar Group',
            'about_title' => 'Tentang Kami',
            'about_intro' => 'Isi profil singkat perusahaan.',
            'about_vision' => 'Visi perusahaan.',
        ]);

        $html = $this->get('/tentang-kami')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '>Tentang Kami</h1>'));
        $this->assertStringNotContainsString('leading-snug">Tentang Kami</h2>', $html);
        $this->assertStringContainsString('Isi profil singkat perusahaan.', $html);
        $this->assertStringContainsString('Visi perusahaan.', $html);
    }

    public function test_about_page_hides_duplicate_heading_from_about_body(): void
    {
        Setting::create([
            'website_name' => 'Zafar Group',
            'about_title' => 'Tentang Kami',
            'about_body' => "# Tentang Kami\n\nIsi dari body lama.",
        ]);

        $html = $this->get('/tentang-kami')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '>Tentang Kami</h1>'));
        $this->assertStringNotContainsString('leading-snug">Tentang Kami</h2>', $html);
        $this->assertStringContainsString('Isi dari body lama.', $html);
    }
}
