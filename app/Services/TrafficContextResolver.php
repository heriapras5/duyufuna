<?php

namespace App\Services;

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
            'menu' => $category?->name ?? 'Layanan',
            'category' => $category?->name,
            'service' => $service?->title,
            'item' => $item?->title,
        ];
    }
}
