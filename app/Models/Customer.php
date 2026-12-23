<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'nama',
        'no_hp',
        'alamat',
        'status',
        'sumber',
        'layanan',
        'item',
        'counts',
    ];

    private ?array $resolvedContextCache = null;

    private ?string $resolvedContextKey = null;

    private ?Traffic $leadTrafficCache = null;

    private ?string $leadTrafficKey = null;

    public const STATUSES = [
        'baru' => 'Baru',
        'pelanggan' => 'Pelanggan',
        'dihubungi' => 'Dihubungi',
        'konversi' => 'Konversi',
        'batal' => 'Batal',
    ];

    public const STATUS_COLORS = [
        'baru' => 'text-white bg-amber-500 border-amber-500',
        'pelanggan' => 'text-white bg-emerald-500 border-emerald-500',
        'dihubungi' => 'text-white bg-sky-500 border-sky-500',
        'konversi' => 'text-white bg-emerald-600 border-emerald-600',
        'batal' => 'text-white bg-red-500 border-red-500',
    ];

    public function histories(): HasMany
    {
        return $this->hasMany(CustomerStatusHistory::class)->oldest('id');
    }

    public function resolvedContext(): array
    {
        $key = implode("\x1F", [
            (string) $this->no_hp,
            (string) $this->sumber,
            (string) $this->layanan,
            (string) $this->item,
        ]);

        if ($this->resolvedContextKey === $key && $this->resolvedContextCache !== null) {
            return $this->resolvedContextCache;
        }

        $legacy = [
            'sumber' => Traffic::isLegacyLabel($this->sumber),
            'layanan' => Traffic::isLegacyLabel($this->layanan),
            'item' => Traffic::isLegacyLabel($this->item),
        ];

        $context = [
            'sumber' => $legacy['sumber'] ? null : Traffic::normalizeLegacyLabel($this->sumber),
            'layanan' => $legacy['layanan'] ? null : Traffic::normalizeLegacyLabel($this->layanan),
            'item' => $legacy['item'] ? null : Traffic::normalizeLegacyLabel($this->item),
        ];

        $needsResolution = in_array(true, $legacy, true)
            || blank($context['sumber'])
            || blank($context['layanan'])
            || blank($context['item']);

        if ($needsResolution && filled($this->no_hp)) {
            $traffic = Traffic::where('is_lead', true)
                ->where('no_hp', $this->no_hp)
                ->orderByDesc('id')
                ->first();

            if ($traffic) {
                $trafficContext = $traffic->resolvedContext();

                if (blank($context['sumber'])) {
                    $context['sumber'] = $trafficContext['category'] ?: $trafficContext['menu'];
                }
                if (blank($context['layanan'])) {
                    $context['layanan'] = $trafficContext['service'];
                }
                if (blank($context['item'])) {
                    $context['item'] = $trafficContext['item'];
                }
            }
        }

        if ($context['sumber'] === null && $legacy['sumber']) {
            $context['sumber'] = Traffic::normalizeLegacyLabel($this->sumber);
        }

        $this->resolvedContextKey = $key;
        $this->resolvedContextCache = $context;

        return $context;
    }

    public function latestLeadTraffic(): ?Traffic
    {
        if (blank($this->no_hp)) {
            return null;
        }

        if ($this->leadTrafficKey === $this->no_hp && $this->leadTrafficCache !== null) {
            return $this->leadTrafficCache;
        }

        $this->leadTrafficKey = $this->no_hp;
        $this->leadTrafficCache = Traffic::where('is_lead', true)
            ->where('no_hp', $this->no_hp)
            ->orderByDesc('id')
            ->first();

        return $this->leadTrafficCache;
    }

    public function pageUrl(): ?string
    {
        return $this->latestLeadTraffic()?->pageUrl();
    }

    public function pageLabel(): ?string
    {
        $traffic = $this->latestLeadTraffic();

        if ($traffic) {
            $label = $traffic->pageLabel();

            if (filled($label)) {
                return $label;
            }
        }

        $context = $this->resolvedContext();

        foreach (['item', 'layanan', 'sumber'] as $field) {
            if (filled($context[$field] ?? null)) {
                return $context[$field];
            }
        }

        return null;
    }

    public function categoryLabel(): ?string
    {
        $context = $this->resolvedContext();

        return filled($context['sumber'])
            ? $context['sumber']
            : (filled($context['layanan']) ? $context['layanan'] : null);
    }

    public function serviceItemLabel(string $separator = ' · '): ?string
    {
        $context = $this->resolvedContext();
        $parts = array_values(array_filter(
            [$context['layanan'], $context['item']],
            fn ($value) => filled($value)
        ));

        return $parts ? implode($separator, $parts) : null;
    }

    public function sumberContext(string $separator = ' · '): ?string
    {
        $context = $this->resolvedContext();
        $parts = array_values(array_filter(
            [$context['sumber'], $context['layanan'], $context['item']],
            fn ($value) => filled($value)
        ));

        return $parts ? implode($separator, $parts) : null;
    }
}