@php
    $copyright = (string) ($globalSetting->footer_copyright ?? '© {year} {website}. All rights reserved.');
    $copyright = str_replace(['{year}', '{website}'], [date('Y'), $globalSetting->website_name ?? 'Zafar Group'], $copyright);
    $waFooterDisplay = $globalSetting?->whatsapp ?: '081293679502';
    $waFooterDigits = preg_replace('/\D+/', '', $waFooterDisplay);
    if (str_starts_with($waFooterDigits, '0')) {
        $waFooterDigits = '62' . substr($waFooterDigits, 1);
    } elseif (str_starts_with($waFooterDigits, '8')) {
        $waFooterDigits = '62' . $waFooterDigits;
    }
    $waFooterLink = $waFooterDigits !== '' ? $waFooterDigits : '6281293679502';
    $socialHandle = function ($url) {
        if (!$url) return null;
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $parts = array_values(array_filter(explode('/', trim($path, '/'))));
        $handle = preg_replace('/[^A-Za-z0-9._]/', '', end($parts) ?: '');
        return ($handle !== '' && !str_ends_with($handle, '.php')) ? '@' . $handle : null;
    };
@endphp
<footer class="bg-[#FFF9EE] relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8 py-14 md:py-16 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 md:gap-16">
            <div class="md:col-span-6 flex flex-col items-start text-left">
                <div class="flex items-center gap-2.5 mb-3">
                    @if($globalSetting && $globalSetting->logo)
                    <div class="w-12 h-12 md:w-16 md:h-16 rounded-full shrink-0">
                        <img src="{{ Storage::url($globalSetting->logo) }}" alt="{{ $globalSetting->website_name ?? 'Logo' }}" width="64" height="64" loading="lazy" class="w-full h-full object-contain rounded-full logo-3d">
                    </div>
                    @else
                    <div class="w-12 h-12 md:w-16 md:h-16 rounded-full bg-[#1E1E1E] flex items-center justify-center shadow-lg shadow-black/10">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#F5A623" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/><path d="M12 2v20" stroke="#F5A623" stroke-width="2.5"/></svg>
                    </div>
                    @endif
                    <div>
                        <h3 class="font-serif font-bold text-[15px] tracking-[0.02em] leading-snug text-[#141414]">{{ $globalSetting->website_name ?? 'Zafar Group' }}</h3>
                        <p class="text-[11px] font-semibold text-[#6E4A06] tracking-[0.08em] uppercase leading-relaxed mt-1">{{ $globalSetting->tagline ?? 'MELAYANI TAMU ALLAH, SEPENUH HATI' }}</p>
                    </div>
                </div>
                <div class="mt-5 max-w-sm rounded-xl bg-white/50 p-4 pl-5 border-l-2 border-[#F5A623] text-[#4B5563] text-[15px] md:text-base leading-[1.75] text-justify">
                    @if($globalSetting && $globalSetting->footer_text)
                    {!! $globalSetting->footer_text !!}
                    @else
                    Platform layanan umroh terlengkap. Solusi perjalanan umroh Anda dengan layanan terbaik, amanah, dan terpercaya.
                    @endif
                </div>
            </div>
            <div class="md:col-span-6 flex flex-col items-start text-left">
                <div class="w-full grid grid-cols-2 gap-4 md:gap-8">
                    <div>
                        <h4 class="text-[#141414] font-semibold text-[13px] md:text-base mb-4 tracking-wide">{{ $globalSetting->footer_contact_heading ?? 'Hubungi Kami' }}</h4>
                        <div class="space-y-2.5 md:space-y-3.5">
                            @if($globalSetting && $globalSetting->address)
                            <div class="flex items-center gap-2 md:gap-3 text-[#4B5563] text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1E1E1E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                </div>
                                <span class="leading-snug">{{ $globalSetting->address }}</span>
                            </div>
                            @endif
                            @if($globalSetting)
                            <a href="https://wa.me/{{ $waFooterLink }}" target="_blank" rel="noopener" aria-label="WhatsApp" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="#25D366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                                </div>
                                <span class="leading-snug">{{ $waFooterDisplay }}</span>
                            </a>
                            @endif
                            @if($globalSetting && $globalSetting->email)
                            <a href="mailto:{{ $globalSetting->email }}" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1E1E1E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                </div>
                                <span class="leading-snug">{{ $globalSetting->email }}</span>
                            </a>
                            @endif
                            @if($globalSetting && $globalSetting->social_instagram)
                            <a href="{{ $globalSetting->social_instagram }}" target="_blank" rel="noopener" aria-label="Instagram" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none">
                                        <defs>
                                            <linearGradient id="footer-ig-gradient" x1="0%" y1="100%" x2="100%" y2="0%">
                                                <stop offset="0%" stop-color="#F58529"/>
                                                <stop offset="25%" stop-color="#DD2A7B"/>
                                                <stop offset="50%" stop-color="#8134AF"/>
                                                <stop offset="75%" stop-color="#515BD4"/>
                                            </linearGradient>
                                        </defs>
                                        <path stroke="url(#footer-ig-gradient)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                                    </svg>
                                </div>
                                <span class="leading-snug">{{ $socialHandle($globalSetting->social_instagram) ?? 'Instagram' }}</span>
                            </a>
                            @endif

                            @if($globalSetting && $globalSetting->social_facebook)
                            <a href="{{ $globalSetting->social_facebook }}" target="_blank" rel="noopener" aria-label="Facebook" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                </div>
                                <span class="leading-snug">{{ $socialHandle($globalSetting->social_facebook) ?? 'Facebook' }}</span>
                            </a>
                            @endif

                            @if($globalSetting && $globalSetting->social_youtube)
                            <a href="{{ $globalSetting->social_youtube }}" target="_blank" rel="noopener" aria-label="YouTube" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="#FF0000"><path fill-rule="evenodd" clip-rule="evenodd" d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 8.432v7.136L15.818 12 9.545 8.432z"/></svg>
                                </div>
                                <span class="leading-snug">{{ $socialHandle($globalSetting->social_youtube) ?? 'YouTube' }}</span>
                            </a>
                            @endif

                            @if($globalSetting && $globalSetting->social_tiktok)
                            <a href="{{ $globalSetting->social_tiktok }}" target="_blank" rel="noopener" aria-label="TikTok" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="#000000"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                </div>
                                <span class="leading-snug">{{ $socialHandle($globalSetting->social_tiktok) ?? 'TikTok' }}</span>
                            </a>
                            @endif

                            @if($globalSetting && $globalSetting->social_threads)
                            <a href="{{ $globalSetting->social_threads }}" target="_blank" rel="noopener" aria-label="Threads" class="flex items-center gap-2 md:gap-3 text-[#6E4A06] hover:underline transition-colors text-xs md:text-base group">
                                <div class="w-7 h-7 md:w-8 md:h-8 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center group-hover:bg-[#FFE9AE] transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="#111827" stroke="none"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.103-2.98.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.71a10.5 10.5 0 0 0-2.215-.221z"/></svg>
                                </div>
                                <span class="leading-snug">{{ $socialHandle($globalSetting->social_threads) ?? 'Threads' }}</span>
                            </a>
                            @endif

                        </div>
                    </div>
                    <div>
                        @php
                            $links = [];
                            if ($globalSetting && $globalSetting->footer_links) {
                                foreach (preg_split('/\r\n|\r|\n/', $globalSetting->footer_links) as $line) {
                                    $line = trim($line);
                                    if ($line === '') continue;
                                    $parts = array_map('trim', explode('|', $line, 2));
                                    $links[] = ['label' => $parts[0] ?? '', 'url' => $parts[1] ?? '#'];
                                }
                            }
                            if (empty($links)) {
                                $links = $defaultFooterLinks ?? [
                                    ['label' => 'Beranda', 'url' => route('home')],
                                    ['label' => 'Tentang Kami', 'url' => route('pages.tentang')],
                                    ['label' => 'Artikel', 'url' => route('articles.index')],
                                    ['label' => 'Galeri Layanan', 'url' => route('pages.galeri')],
                                    ['label' => 'Testimoni', 'url' => route('pages.testimoni')],
                                    ['label' => 'FAQ', 'url' => route('pages.faq')],
                                    ['label' => 'Kontak', 'url' => route('pages.kontak')],
                                ];
                            }
                        @endphp
                        <h4 class="text-[#141414] font-semibold text-[13px] md:text-base mb-4 tracking-wide">{{ $globalSetting->footer_links_heading ?? 'Menu-Menu' }}</h4>
                        <ul class="space-y-1.5 md:space-y-2">
                            @foreach($links as $link)
                            <li><a href="{{ $link['url'] }}" class="text-[#6E4A06] hover:underline transition text-xs md:text-base">{{ $link['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="relative z-10 bg-gradient-to-r from-[#17130F] via-[#241F17] to-[#17130F]">
        <div class="h-px w-full bg-gradient-to-r from-transparent via-[#E09213] to-transparent"></div>
        <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8 py-5 text-center">
            <p class="text-[#FFF9EE]/85 text-xs md:text-[13px] tracking-[0.01em]">{{ $copyright }}</p>
        </div>
    </div>
</footer>
