<?php

if (! function_exists('highlight_brand_text')) {
    function highlight_brand_text(?string $text, ?string $brand, string $class = 'text-gradient-gold-deep'): string
    {
        $text = (string) $text;
        $brand = trim((string) $brand);

        if ($text === '') {
            return '';
        }

        $safe = e($text);

        if ($brand === '') {
            return $safe;
        }

        $pattern = '/' . preg_quote(e($brand), '/') . '/iu';

        return preg_replace(
            $pattern,
            '<span class="' . e($class) . '">$0</span>',
            $safe
        ) ?? $safe;
    }
}

if (! function_exists('rich_text')) {
    /**
     * Render konten dari editor Summernote. Data lama yang masih berupa teks
     * biasa tetap diproses sebagai Markdown agar tidak kehilangan paragraf.
     */
    function rich_text(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if (preg_match('/<[a-z][^>]*>/i', $value) === 1) {
            return $value;
        }

        return \Illuminate\Support\Str::markdown($value);
    }
}
