@extends('layouts.public')

@section('title', 'Tentang Kami')
@section('meta_description', 'Kenali lebih dekat ' . ($globalSetting->website_name ?? 'Zafar Group') . ' dan komitmen kami dalam memberikan layanan umroh terbaik.')

@section('no_hero', true)

@section('content')
    @php
        $aboutImage = $setting->about_image ?? null;
        if (!$aboutImage && $setting->about_banner) $aboutImage = $setting->about_banner;

        $pageTitle = trim((string) ($setting->about_title ?? '')) ?: 'Tentang Kami';
        $pageTitleLower = mb_strtolower($pageTitle);
    @endphp

    <section class="px-4 sm:px-6 lg:px-8 pt-5 pb-12 md:pt-8 md:pb-16">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 xl:gap-16 items-start">

                {{-- Kolom gambar: sticky di desktop, gambar mengikuti rasio aslinya --}}
                <div class="scroll-reveal-left lg:col-span-5 lg:sticky lg:top-24 self-start">
                    <div class="relative mx-auto max-w-xl lg:max-w-none">
                        <div class="rounded-3xl overflow-hidden ring-1 ring-[#E7D9B8] shadow-[0_16px_40px_-20px_rgba(30,30,30,0.25)]">
                            @if($aboutImage)
                            <img src="{{ Storage::url($aboutImage) }}" alt="{{ $setting->about_title ?? 'Tentang Kami' }}" loading="lazy" class="w-full h-auto object-contain">
                            @else
                            <div class="relative w-full aspect-[4/3] bg-emerald-50 flex items-center justify-center overflow-hidden">
                                <div class="relative w-12 h-12 rounded-xl bg-white shadow-sm flex items-center justify-center ring-1 ring-emerald-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1E1E1E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="absolute -bottom-2 left-8 right-8 h-0.5 rounded-full bg-gradient-to-r from-transparent via-[#F5A623] to-transparent pointer-events-none"></div>
                    </div>
                </div>

                {{-- Kolom teks: judul + konten admin --}}
                <div class="scroll-reveal-right lg:col-span-7 min-w-0">
                    <h1 class="font-serif text-2xl md:text-3xl lg:text-4xl font-bold text-gray-900 leading-tight tracking-tight">{{ $pageTitle }}</h1>
                    <div class="mt-4 h-0.5 w-16 rounded-full bg-gradient-to-r from-[#F5A623] to-[#E09213]"></div>

                    @php
                        $aboutSections = [];

                        $intro = trim((string) ($setting->about_intro ?? ''));
                        $vision = trim((string) ($setting->about_vision ?? ''));
                        $mission = trim((string) ($setting->about_mission ?? ''));

                        if ($intro !== '' || $vision !== '' || $mission !== '') {
                            if ($intro !== '') {
                                $aboutSections[] = [
                                    'title' => 'Tentang Kami',
                                    'body' => rich_text($intro),
                                ];
                            }
                            if ($vision !== '') {
                                $aboutSections[] = [
                                    'title' => 'Visi',
                                    'body' => rich_text($vision),
                                ];
                            }
                            if ($mission !== '') {
                                $aboutSections[] = [
                                    'title' => 'Misi',
                                    'body' => rich_text($mission),
                                ];
                            }
                        } elseif ($setting && $setting->about_body) {
                            $aboutHtml = \Illuminate\Support\Str::markdown($setting->about_body);
                            $dom = new \DOMDocument();
                            $previous = libxml_use_internal_errors(true);
                            $dom->loadHTML('<?xml encoding="UTF-8"><body>' . $aboutHtml . '</body>');
                            libxml_clear_errors();
                            libxml_use_internal_errors($previous);

                            $body = $dom->getElementsByTagName('body')->item(0);
                            $current = ['title' => '', 'body' => ''];

                            if ($body) {
                                foreach ($body->childNodes as $node) {
                                    $isHeading = $node->nodeType === XML_ELEMENT_NODE
                                        && in_array(strtolower($node->nodeName), ['h1', 'h2', 'h3'], true);

                                    if ($isHeading) {
                                        if (trim($current['title']) !== '' || trim($current['body']) !== '') {
                                            $aboutSections[] = $current;
                                        }
                                        $current = ['title' => trim($node->textContent), 'body' => ''];
                                    } else {
                                        $current['body'] .= $dom->saveHTML($node);
                                    }
                                }
                            }

                            if (trim($current['title']) !== '' || trim($current['body']) !== '') {
                                $aboutSections[] = $current;
                            }
                        }
                    @endphp

                    @if(count($aboutSections) > 0)
                    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6 lg:gap-7 lg:items-start">
                        @foreach($aboutSections as $section)
                        @php
                            $sectionTitle = trim((string) ($section['title'] ?? ''));
                            $isDuplicateTitle = $sectionTitle !== '' && mb_strtolower($sectionTitle) === $pageTitleLower;
                        @endphp
                        <div class="self-start rounded-2xl border border-[#E7D9B8] bg-white p-5 md:p-6 shadow-[0_2px_12px_rgba(30,30,30,0.05)] {{ $loop->first ? 'lg:col-span-2' : '' }}">
                            @if($sectionTitle !== '' && !$isDuplicateTitle)
                            <h2 class="font-serif text-lg md:text-xl font-bold text-[#8C5F09] leading-snug">{{ $sectionTitle }}</h2>
                            <div class="mt-3 mb-4 h-0.5 w-12 rounded-full bg-gradient-to-r from-[#F5A623] to-transparent"></div>
                            @endif
                            <div class="article-content text-[15px] md:text-base leading-[1.8] text-[#374151]">{!! $section['body'] !!}</div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="mt-6 rounded-2xl border border-dashed border-gray-200 bg-gray-50/60 p-6">
                        <p class="text-gray-500 leading-relaxed text-sm md:text-base">Belum ada konten untuk halaman ini. Silakan lengkapi melalui pengaturan admin.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
