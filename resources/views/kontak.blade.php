@extends('layouts.public')

@section('title', 'Kontak')
@section('meta_description', 'Hubungi ' . ($globalSetting->website_name ?? 'Zafar Group') . ' untuk konsultasi umroh dan haji, informasi keagenan, serta lokasi kantor pusat.')
@section('no_hero', true)
@section('breadcrumb', 'Kontak')

@section('content')
@php
    $brandName = $globalSetting->website_name ?? 'Zafar Group';
    $kontakTitle = $setting?->kontak_title ?: 'Hubungi Kami';
    $kontakSubtitle = $setting?->kontak_subtitle ?: 'Kami siap membantu kebutuhan perjalanan umroh dan haji Anda. Silakan kirim pesan atau hubungi kami langsung melalui kontak di bawah ini.';
    $alamatKantor = $setting?->kontak_address ?: 'Legalize IDN, Jl. Wolter Monginsidi No.107A, RT.6/RW.6, Rw. Bar., Kec. Kby. Baru, Kota Jakarta Selatan, DKI Jakarta 12170';
    $mapsEmbed = $setting?->kontak_maps_embed ?: 'https://www.google.com/maps?q=Legalize%20IDN%2C%20Jl.%20Wolter%20Monginsidi%20No.107A%2C%20Jakarta&output=embed';
    $instagramUrl = $setting?->social_instagram ?: 'https://www.instagram.com/zafargroup.id';
    $threadsUrl = $setting?->social_threads ?: 'https://www.threads.com/@zafargroup.id';

    $socialHandle = static function (?string $url, string $fallback): string {
        $path = trim((string) parse_url((string) $url, PHP_URL_PATH), '/');
        $path = ltrim($path, '@');

        return $path !== '' ? '@' . $path : $fallback;
    };

    $instagramHandle = $socialHandle($instagramUrl, 'zafargroup.id');
    $threadsHandle = $socialHandle($threadsUrl, '@zafargroup.id');

    $formatWa = static function (?string $number): string {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $digits) ?: $digits;
    };

    $waLink = static function (?string $number): string {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    };

    $waKonsultan = $setting?->kontak_wa_konsultan ?: '6282326140497';
    $waKeagenan = $setting?->kontak_wa_keagenan ?: '6282326140507';
@endphp

{{-- Peta: full width, menempel langsung di bawah header --}}
<div class="w-full leading-none">
    <iframe title="Peta Head Office {{ $brandName }}"
            src="{{ $mapsEmbed }}"
            width="100%" height="240" loading="eager" referrerpolicy="no-referrer-when-downgrade"
            class="block w-full h-[180px] md:h-[240px] border-0"></iframe>
</div>

<section class="px-4 md:px-6 lg:px-8 pt-6 pb-12 md:pt-8 md:pb-16 max-w-7xl mx-auto scroll-reveal">
    {{-- Judul di bawah peta, rata tengah --}}
    <div class="mb-7 md:mb-9 max-w-2xl mx-auto text-center">
        <h1 class="font-serif text-xl md:text-2xl lg:text-[28px] font-bold text-gray-900 leading-tight">{{ $kontakTitle }}</h1>
        <p class="text-sm md:text-[15px] text-gray-600 leading-relaxed mt-2">{{ $kontakSubtitle }}</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 md:gap-8">
        {{-- Form Kontak --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-5 md:p-7 shadow-sm">
            <h2 class="text-lg md:text-xl font-bold text-gray-900 mb-1">Kirim Pesan</h2>
            <p class="text-sm text-gray-500 mb-5">Isi data berikut dan tim kami akan segera merespons.</p>

            @if(session('success'))
            <div class="mb-5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-2.5 text-sm text-[#065F46]">
                {{ session('success') }}
            </div>
            @endif

            <form method="POST" action="{{ route('kontak.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="nama" class="block text-sm font-semibold text-gray-800 mb-1.5">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required autocomplete="name"
                           placeholder="Masukkan nama Anda"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-gold focus:bg-white focus:ring-2 focus:ring-gold/25 outline-none transition">
                    @error('nama') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="no_hp" class="block text-sm font-semibold text-gray-800 mb-1.5">No WhatsApp</label>
                    <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" required autocomplete="tel"
                           placeholder="08xxxxxxxxxx"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-gold focus:bg-white focus:ring-2 focus:ring-gold/25 outline-none transition">
                    @error('no_hp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-800 mb-1.5">Email <span class="font-normal text-gray-500">(opsional)</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                           placeholder="nama@email.com"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-gold focus:bg-white focus:ring-2 focus:ring-gold/25 outline-none transition">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="pesan" class="block text-sm font-semibold text-gray-800 mb-1.5">Pesan</label>
                    <textarea id="pesan" name="pesan" rows="5" required placeholder="Tuliskan kebutuhan atau pertanyaan Anda"
                              class="w-full rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-gold focus:bg-white focus:ring-2 focus:ring-gold/25 outline-none transition">{{ old('pesan') }}</textarea>
                    @error('pesan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary justify-center px-6 py-2.5 text-sm">
                    Kirim Pesan
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </form>
        </div>

        {{-- Informasi Kontak --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-5 md:p-7 shadow-sm">
            <h2 class="text-lg md:text-xl font-bold text-gray-900 mb-1">Informasi Kontak</h2>
            <p class="text-sm text-gray-500 mb-5">Berbagai cara untuk terhubung dengan tim {{ $brandName }}.</p>

            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center text-gold-text">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">Head Office</p>
                        <p class="text-sm text-gray-600 leading-relaxed mt-0.5">{{ $alamatKantor }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center text-gold-text">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="#25D366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Konsultan Umroh</p>
                        <a href="https://wa.me/{{ $waLink($waKonsultan) }}" target="_blank" rel="noopener" class="text-sm text-gray-600 hover:text-gold-text hover:underline transition">{{ $formatWa($waKonsultan) }}</a>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center text-gold-text">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Informasi Keagenan</p>
                        <a href="https://wa.me/{{ $waLink($waKeagenan) }}" target="_blank" rel="noopener" class="text-sm text-gray-600 hover:text-gold-text hover:underline transition">{{ $formatWa($waKeagenan) }}</a>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center text-gold-text">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <defs>
                                <linearGradient id="kontak-ig-gradient" x1="0%" y1="100%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#F58529"/>
                                    <stop offset="25%" stop-color="#DD2A7B"/>
                                    <stop offset="50%" stop-color="#8134AF"/>
                                    <stop offset="75%" stop-color="#515BD4"/>
                                </linearGradient>
                            </defs>
                            <path stroke="url(#kontak-ig-gradient)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Instagram</p>
                        <a href="{{ $instagramUrl }}" target="_blank" rel="noopener" class="text-sm text-gray-600 hover:text-gold-text hover:underline transition break-all">{{ ltrim($instagramHandle, '@') }}</a>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center text-gold-text">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="#111827" stroke="none"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.103-2.98.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.71a10.5 10.5 0 0 0-2.215-.221z"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Threads</p>
                        <a href="{{ $threadsUrl }}" target="_blank" rel="noopener" class="text-sm text-gray-600 hover:text-gold-text hover:underline transition break-all">{{ $threadsHandle }}</a>
                    </div>
                </div>

                @if($globalSetting && $globalSetting->email)
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-[#FFF3D6] flex items-center justify-center text-gold-text">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Email</p>
                        <a href="mailto:{{ $globalSetting->email }}" class="text-sm text-gray-600 hover:text-gold-text hover:underline transition break-all">{{ $globalSetting->email }}</a>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
