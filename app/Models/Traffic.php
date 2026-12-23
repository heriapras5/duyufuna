<?php

namespace App\Models;

use App\Services\TrafficContextResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Traffic extends Model
{
    protected $table = 'traffics';

    public const LEGACY_MENU_LABELS = [
        'Detail Show' => 'Layanan',
        'Produk Show' => 'Layanan',
        'Detail Layanan' => 'Layanan',
        'Pages Kontak' => 'Kontak',
        'Page Kontak' => 'Kontak',
        'Halaman Kontak' => 'Kontak',
        'Pages Galeri' => 'Galeri Layanan',
        'Galeri' => 'Galeri Layanan',
    ];

    private ?array $resolvedContextCache = null;

    private ?string $resolvedContextKey = null;

    public static function isLegacyLabel(?string $value): bool
    {
        $lower = strtolower(trim((string) $value));

        if ($lower === '') {
            return false;
        }

        foreach (array_keys(self::LEGACY_MENU_LABELS) as $legacy) {
            if (strtolower($legacy) === $lower) {
                return true;
            }
        }

        return false;
    }

    public static function normalizeLegacyLabel(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        if ($trimmed === '') {
            return null;
        }

        foreach (self::LEGACY_MENU_LABELS as $legacy => $label) {
            if (strcasecmp($trimmed, $legacy) === 0) {
                return $label;
            }
        }

        return $trimmed;
    }

    protected $fillable = [
        'route_name', 'menu', 'url', 'referrer', 'ip',
        'user_agent', 'device', 'is_lead',
        'nama', 'no_hp', 'category', 'service', 'item', 'status',
    ];

    protected function casts(): array
    {
        return [
            'is_lead' => 'boolean',
        ];
    }

    public function scopeLeads($query)
    {
        return $query->where('is_lead', true);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'no_hp', 'no_hp');
    }

    public function resolvedContext(): array
    {
        $key = implode("\x1F", [
            (string) $this->route_name,
            (string) $this->url,
            (string) $this->referrer,
            (string) $this->menu,
            (string) $this->category,
            (string) $this->service,
            (string) $this->item,
            (string) $this->no_hp,
            (string) $this->ip,
            (string) $this->created_at,
            $this->is_lead ? '1' : '0',
        ]);

        if ($this->resolvedContextKey === $key && $this->resolvedContextCache !== null) {
            return $this->resolvedContextCache;
        }

        $context = [
            'menu' => self::normalizeLegacyLabel($this->menu),
            'category' => self::normalizeLegacyLabel($this->category),
            'service' => self::normalizeLegacyLabel($this->service),
            'item' => self::normalizeLegacyLabel($this->item),
        ];

        $legacy = [
            'menu' => self::isLegacyLabel($this->menu),
            'category' => self::isLegacyLabel($this->category),
            'service' => self::isLegacyLabel($this->service),
            'item' => self::isLegacyLabel($this->item),
        ];

        // Nilai label teknis lama tidak boleh tampil sebagai konteks.
        foreach ($legacy as $field => $isLegacy) {
            if ($isLegacy) {
                $context[$field] = null;
            }
        }

        $isLead = (bool) $this->is_lead || $this->route_name === 'customer.store';
        $routeNeedsContext = in_array($this->route_name, [
            'detail.show', 'produk.show', 'category.show',
            'category.service', 'service.detail',
        ], true);

        $needsResolution = in_array(true, $legacy, true)
            || $routeNeedsContext
            || in_array($this->route_name, ['detail.show', 'produk.show'], true)
                && (blank($context['category']) || blank($context['item']))
            || in_array($this->route_name, ['category.service', 'service.detail'], true)
                && (blank($context['category']) || blank($context['service']))
            || $isLead && (blank($context['category']) || blank($context['service']) || blank($context['item']))
            || (blank($context['menu']) && blank($context['category'])
                && blank($context['service']) && blank($context['item']));

        if ($needsResolution) {
            $resolver = app(TrafficContextResolver::class);
            $incoming = $isLead
                ? $resolver->resolveUrl($this->referrer)
                : $resolver->resolveUrl($this->url);

            $overrideAll = !$isLead && $routeNeedsContext;

            foreach (['menu', 'category', 'service', 'item'] as $field) {
                $candidate = $incoming[$field] ?? null;

                if (blank($candidate) || self::isLegacyLabel($candidate)) {
                    continue;
                }

                if ($isLead) {
                    if ($field === 'menu') {
                        continue;
                    }

                    if (blank($context[$field])) {
                        $context[$field] = $candidate;
                    }
                } elseif ($overrideAll || blank($context[$field]) || $legacy[$field]) {
                    $context[$field] = $candidate;
                }
            }
        }

        // Lead: lengkapi dari data Customer mentah dan kunjungan terakhir dengan IP sama.
        if ($isLead) {
            if (blank($context['category']) || blank($context['service']) || blank($context['item'])) {
                $customer = filled($this->no_hp)
                    ? Customer::where('no_hp', $this->no_hp)->orderByDesc('id')->first()
                    : null;

                if ($customer) {
                    foreach ([
                        'category' => $customer->sumber,
                        'service' => $customer->layanan,
                        'item' => $customer->item,
                    ] as $field => $value) {
                        if (blank($context[$field]) && filled($value) && !self::isLegacyLabel($value)) {
                            $context[$field] = trim((string) $value);
                        }
                    }
                }
            }

            if ((blank($context['category']) || blank($context['item'])) && filled($this->ip)) {
                $query = static::query()
                    ->where('is_lead', false)
                    ->where('ip', $this->ip)
                    ->where(function ($candidateQuery) {
                        $candidateQuery->whereNotNull('category')
                            ->orWhere('url', 'like', '%/detail/%')
                            ->orWhere('url', 'like', '%/category/%')
                            ->orWhere('url', 'like', '%/service/%');
                    });

                if ($this->created_at) {
                    $query->whereBetween('created_at', [
                        $this->created_at->copy()->subMinutes(30),
                        $this->created_at,
                    ]);
                }

                $previous = $query->orderByDesc('created_at')->orderByDesc('id')->first();

                if ($previous && $previous->id !== $this->id) {
                    $previousContext = $previous->resolvedContext();

                    foreach (['category', 'service', 'item'] as $field) {
                        if (blank($context[$field]) && filled($previousContext[$field] ?? null)) {
                            $context[$field] = $previousContext[$field];
                        }
                    }
                }
            }
        }

        if (blank($context['menu'])) {
            $context['menu'] = $context['category'] ?: null;
        }

        if (blank($context['menu']) && self::isLegacyLabel($this->menu)) {
            $context['menu'] = self::normalizeLegacyLabel($this->menu);
        }

        $this->resolvedContextKey = $key;
        $this->resolvedContextCache = $context;

        return $context;
    }

    public function isLeadTraffic(): bool
    {
        return (bool) $this->is_lead || $this->route_name === 'customer.store';
    }

    public function pageUrl(): ?string
    {
        $url = $this->isLeadTraffic() ? $this->referrer : $this->url;

        return filled($url) ? $url : null;
    }

    public function pageLabel(): ?string
    {
        $isLead = $this->isLeadTraffic();
        $resolver = app(TrafficContextResolver::class);
        $sourceUrl = $isLead ? $this->referrer : $this->url;

        if (filled($sourceUrl)) {
            $label = $resolver->resolvePageLabel($sourceUrl);

            if (filled($label)) {
                return $label;
            }
        }

        if ($isLead) {
            $context = $this->resolvedContext();

            foreach (['item', 'service', 'category', 'menu'] as $field) {
                if (filled($context[$field] ?? null)) {
                    return $context[$field];
                }
            }

            return null;
        }

        $label = $this->menuLabel();

        if (filled($label)) {
            return $label;
        }

        if (filled($this->referrer)) {
            return $resolver->resolvePageLabel($this->referrer);
        }

        return null;
    }

    public function categoryLabel(): ?string
    {
        $context = $this->resolvedContext();

        return filled($context['category'])
            ? $context['category']
            : (filled($context['service']) ? $context['service'] : null);
    }

    public function serviceItemLabel(string $separator = ' · '): ?string
    {
        $context = $this->resolvedContext();
        $parts = array_values(array_filter(
            [$context['service'], $context['item']],
            fn ($value) => filled($value)
        ));

        return $parts ? implode($separator, $parts) : null;
    }

    public function contextLabel(string $separator = ' · '): ?string
    {
        $context = $this->resolvedContext();
        $parts = array_values(array_filter(
            [$context['category'], $context['service'], $context['item']],
            fn ($value) => filled($value)
        ));

        return $parts ? implode($separator, $parts) : null;
    }

    public function menuGroupLabel(): ?string
    {
        $context = $this->resolvedContext();
        $pageLabel = trim((string) ($this->pageLabel() ?? ''));
        $pageKey = mb_strtolower($pageLabel);

        $primary = [];
        $secondary = [];

        foreach ([
            $context['service'] ?? null,
            $context['category'] ?? null,
        ] as $candidate) {
            $value = trim((string) $candidate);

            if ($value !== '') {
                $primary[] = $value;
            }
        }

        $menuCandidates = [$context['menu'] ?? null];

        if (!self::isLegacyLabel($this->menu)) {
            $menuCandidates[] = self::normalizeLegacyLabel($this->menu);
        }

        foreach ($menuCandidates as $candidate) {
            $value = trim((string) $candidate);

            if ($value !== '') {
                $secondary[] = $value;
            }
        }

        foreach (array_merge($primary, $secondary) as $value) {
            if (mb_strtolower($value) !== $pageKey) {
                return $value;
            }
        }

        return $primary[0] ?? null;
    }

    public function menuLabel(): ?string
    {
        $context = $this->resolvedContext();
        $item = trim((string) ($context['item'] ?? ''));

        if ($item !== '') {
            $category = trim((string) ($context['category'] ?? ''));

            if ($category !== '' && !Str::startsWith(Str::lower($item), Str::lower($category))) {
                return $category . ' ' . $item;
            }

            return $item;
        }

        $label = $context['menu'] ?? null;

        if ($label === null) {
            $label = self::normalizeLegacyLabel($this->menu);
        }

        return $label !== null ? trim((string) $label) : null;
    }
}
