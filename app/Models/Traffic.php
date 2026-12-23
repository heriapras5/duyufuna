<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Traffic extends Model
{
    protected $table = 'traffics';

    public const LEGACY_MENU_LABELS = [
        'Detail Show' => 'Detail Layanan',
        'Produk Show' => 'Detail Layanan',
        'Pages Kontak' => 'Kontak',
        'Page Kontak' => 'Kontak',
        'Halaman Kontak' => 'Kontak',
        'Pages Galeri' => 'Galeri Layanan',
        'Galeri' => 'Galeri Layanan',
    ];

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

    public function contextLabel(string $separator = ' · '): ?string
    {
        $parts = array_values(array_filter(
            [$this->category, $this->service, $this->item],
            fn ($value) => filled($value)
        ));

        return $parts ? implode($separator, $parts) : null;
    }

    public function menuLabel(): ?string
    {
        $menu = trim((string) $this->menu);

        if ($menu === '') {
            return null;
        }

        foreach (self::LEGACY_MENU_LABELS as $legacy => $label) {
            if (strcasecmp($menu, $legacy) === 0) {
                return $label;
            }
        }

        return $this->menu;
    }
}
