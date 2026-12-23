<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceItem;

class TrafficContextResolver
{
    public const MENU_LABELS = [
        'home' => 'Beranda',
        'pages.tentang' => 'Tentang Kami',
        'pages.galeri' => 'Galeri Layanan',
        'pages.testimoni' => 'Testimoni',
        'pages.faq' => 'FAQ',
        'pages.kontak' => 'Kontak',
        'services.index' => 'Layanan',
        'articles.index' => 'Artikel',
        'articles.show' => 'Artikel',
    ];

    /**
     * Resolve menu/kategori/layanan/item untuk route yang sedang diakses.
     */
    public function resolveRoute(?string $routeName, array $parameters = []): array
    {
        if (!$routeName) {
            return $this->emptyContext();
        }

        if (isset(self::MENU_LABELS[$routeName])) {
            return array_merge($this->emptyContext(), ['menu' => self::MENU_LABELS[$routeName]]);
        }

        return match ($routeName) {
            'articles.category' => $this->articleCategory($this->param($parameters, 'slug')),
            'category.show' => $this->categoryContext($this->param($parameters, 'slug')),
            'category.service' => $this->categoryServiceContext(
                $this->param($parameters, 'category'),
                $this->param($parameters, 'service')
            ),
            'service.detail' => $this->serviceDetailContext($this->param($parameters, 'slug')),
            'detail.show', 'produk.show' => $this->itemDetailContext($this->param($parameters, 'slug')),
            default => array_merge($this->emptyContext(), [
                'menu' => $this->fallbackRouteLabel($routeName),
            ]),
        };
    }

    /**
     * Resolve konteks dari URL (dipakai untuk backfill data lama).
     */
    public function resolveUrl(?string $url): array
    {
        if (!$url) {
            return $this->emptyContext();
        }

        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($segment) => $segment !== ''));

        if (empty($segments)) {
            return array_merge($this->emptyContext(), ['menu' => self::MENU_LABELS['home']]);
        }

        $first = $segments[0];

        if ($first === 'detail' || $first === 'produk') {
            return $this->itemDetailContext($segments[1] ?? null);
        }

        if ($first === 'category') {
            if (count($segments) >= 3) {
                return $this->categoryServiceContext($segments[1], $segments[2]);
            }

            return $this->categoryContext($segments[1] ?? null);
        }

        if ($first === 'service') {
            return $this->serviceDetailContext($segments[1] ?? null);
        }

        if ($first === 'artikel' && ($segments[1] ?? null) === 'kategori') {
            return $this->articleCategory($segments[2] ?? null);
        }

        $staticLabels = [
            'tentang-kami' => 'Tentang Kami',
            'galeri' => 'Galeri Layanan',
            'testimoni' => 'Testimoni',
            'faq' => 'FAQ',
            'kontak' => 'Kontak',
            'services' => 'Layanan',
            'articles' => 'Artikel',
            'artikel' => 'Artikel',
        ];

        if (isset($staticLabels[$first])) {
            return array_merge($this->emptyContext(), ['menu' => $staticLabels[$first]]);
        }

        return array_merge($this->emptyContext(), [
            'menu' => ucwords(str_replace(['-', '_'], ' ', $first)),
        ]);
    }

    /**
     * Label halaman yang mudah dibaca dari URL, tanpa pernah menampilkan URL mentah.
     */
    public function resolvePageLabel(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
        $hostKey = preg_replace('/^www\./i', '', $host) ?? '';
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($segment) => $segment !== ''));
        $first = $segments[0] ?? null;

        $knownPrefixes = [
            'detail', 'produk', 'category', 'service',
            'articles', 'artikel', 'tentang-kami', 'galeri',
            'testimoni', 'faq', 'kontak', 'services',
        ];

        $internalHosts = array_filter(array_map(
            fn ($value) => strtolower(preg_replace('/^www\./i', '', (string) $value) ?? ''),
            [
                parse_url((string) config('app.url'), PHP_URL_HOST),
                request()->getHost(),
            ]
        ));

        $isExternal = $hostKey !== '' && !in_array($hostKey, $internalHosts, true);
        $knownExternalLabel = $this->knownExternalHostLabel($hostKey);

        if ($isExternal && $knownExternalLabel !== null && !in_array($first, $knownPrefixes, true)) {
            return $knownExternalLabel;
        }

        if (empty($segments)) {
            return self::MENU_LABELS['home'];
        }

        if ($isExternal && !in_array($first, $knownPrefixes, true)) {
            return $knownExternalLabel ?: $hostKey;
        }

        if ($first === 'detail' || $first === 'produk') {
            $context = $this->resolveUrl($url);

            return $context['item'] ?: $this->humanizeSlug($segments[1] ?? null);
        }

        if ($first === 'category') {
            $context = $this->resolveUrl($url);

            if (count($segments) >= 3) {
                return $context['service'] ?: $this->humanizeSlug($segments[2] ?? null);
            }

            return $context['category'] ?: $this->humanizeSlug($segments[1] ?? null);
        }

        if ($first === 'service') {
            $context = $this->resolveUrl($url);

            return $context['service'] ?: $this->humanizeSlug($segments[1] ?? null);
        }

        if ($first === 'articles') {
            if (isset($segments[1])) {
                $title = Article::where('slug', $segments[1])->value('title');

                return $title ?: $this->humanizeSlug($segments[1]);
            }

            return self::MENU_LABELS['articles.index'];
        }

        if ($first === 'artikel' && ($segments[1] ?? null) === 'kategori') {
            $slug = $segments[2] ?? null;
            $name = $slug ? ArticleCategory::where('slug', $slug)->value('name') : null;

            return $name ?: ($this->humanizeSlug($slug) ?: 'Artikel');
        }

        $staticLabels = [
            'tentang-kami' => 'Tentang Kami',
            'galeri' => 'Galeri Layanan',
            'testimoni' => 'Testimoni',
            'faq' => 'FAQ',
            'kontak' => 'Kontak',
            'services' => 'Layanan',
        ];

        if (isset($staticLabels[$first])) {
            return $staticLabels[$first];
        }

        if ($first === 'artikel') {
            return 'Artikel';
        }

        return $this->humanizeSlug(end($segments) ?: $first);
    }

    private function humanizeSlug(?string $slug): ?string
    {
        $slug = trim((string) $slug, '/');

        if ($slug === '') {
            return null;
        }

        $slug = preg_replace('/\.(html?|php)$/i', '', $slug) ?? $slug;
        $text = ucwords(str_replace(['-', '_'], ' ', urldecode($slug)));

        return trim($text) ?: null;
    }

    private function knownExternalHostLabel(string $host): ?string
    {
        $host = strtolower(preg_replace('/^www\./i', '', $host) ?? $host);

        $known = [
            'google.' => 'Google',
            'instagram.com' => 'Instagram',
            'facebook.com' => 'Facebook',
            'm.facebook.com' => 'Facebook',
            'wa.me' => 'WhatsApp',
            'whatsapp.com' => 'WhatsApp',
            'tiktok.com' => 'TikTok',
            'youtube.com' => 'YouTube',
            'twitter.com' => 'X',
            'x.com' => 'X',
            'bing.com' => 'Bing',
            'duckduckgo.com' => 'DuckDuckGo',
        ];

        foreach ($known as $needle => $label) {
            if (str_contains($host, rtrim($needle, '.'))) {
                return $label;
            }
        }

        return null;
    }

    private function emptyContext(): array
    {
        return [
            'menu' => null,
            'category' => null,
            'service' => null,
            'item' => null,
        ];
    }

    private function fallbackRouteLabel(?string $routeName): ?string
    {
        if (!$routeName) {
            return null;
        }

        $segments = explode('.', $routeName);
        $last = str_replace(['-', '_'], ' ', (string) end($segments));

        if (count($segments) > 1 && in_array(strtolower($last), ['show', 'index', 'detail'], true)) {
            $parent = str_replace(['-', '_'], ' ', (string) $segments[count($segments) - 2]);

            return ucwords($parent) ?: null;
        }

        return ucwords($last) ?: null;
    }

    private function param(array $parameters, string $key): ?string
    {
        $value = $parameters[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    private function articleCategory(?string $slug): array
    {
        $category = $slug ? ArticleCategory::where('slug', $slug)->first() : null;

        return array_merge($this->emptyContext(), ['menu' => $category?->name]);
    }

    private function categoryContext(?string $slug): array
    {
        $category = $slug ? Category::where('slug', $slug)->first() : null;

        return [
            'menu' => $category?->name,
            'category' => $category?->name,
            'service' => null,
            'item' => null,
        ];
    }

    private function categoryServiceContext(?string $categorySlug, ?string $serviceSlug): array
    {
        $category = $categorySlug ? Category::where('slug', $categorySlug)->first() : null;
        $service = ($category && $serviceSlug)
            ? $category->services()->where('slug', $serviceSlug)->first()
            : null;

        return [
            'menu' => $category?->name,
            'category' => $category?->name,
            'service' => $service?->title,
            'item' => null,
        ];
    }

    private function serviceDetailContext(?string $slug): array
    {
        $service = $slug
            ? Service::where('slug', $slug)->with('category')->first()
            : null;
        $category = $service?->category;

        return [
            'menu' => $category?->name,
            'category' => $category?->name,
            'service' => $service?->title,
            'item' => null,
        ];
    }

    private function itemDetailContext(?string $slug): array
    {
        $item = $slug
            ? ServiceItem::where('slug', $slug)->with('service.category')->first()
            : null;
        $service = $item?->service;
        $category = $service?->category;

        return [
            'menu' => $category?->name,
            'category' => $category?->name,
            'service' => $service?->title,
            'item' => $item?->title,
        ];
    }
}
