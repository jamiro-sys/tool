@props(['titel' => null, 'beschreibung' => null, 'seoTitel' => null])
@php
    $reiter = \App\Support\Webseite::reiter();
    $band = \App\Support\Webseite::ankuendigung();
    $haupt = \App\Models\Sponsor::where('hauptsponsor', true)->orderBy('sortierung')->first();
    $eingeloggt = auth()->check();
    $kopf = \App\Support\Webseite::kopf();
    $social = \App\Support\Webseite::social();
    $recht = \App\Support\Webseite::rechtlicheLinks();
@endphp
<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#B8161C">
    <title>{{ $seoTitel ?: ($titel ? $titel.' | ' : '').'Raiffeisen-Hallencup FC Münsterlingen' }}</title>
    <meta name="description" content="{{ $beschreibung ?: 'Raiffeisen-Hallencup des FC Münsterlingen: Turniere, Spielplan, Infos und Sponsoren.' }}">
    <meta property="og:title" content="{{ $seoTitel ?: ($titel ? $titel.' | ' : '').'Raiffeisen-Hallencup' }}">
    <meta property="og:description" content="{{ $beschreibung ?: 'Raiffeisen-Hallencup des FC Münsterlingen: Turniere, Spielplan, Infos und Sponsoren.' }}">
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/favicon-32.png?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="/img/favicon-16.png?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2">
    @vite(['resources/css/app.css', 'resources/js/webseite.js'])
</head>
<body class="flex min-h-screen flex-col bg-kreide" data-webseite>
    <div x-data="{ menue: false }" class="sticky top-0 z-30">
        <x-anstoss :href="route('webseite.start')" :zeile1="$kopf['zeile1']" :zeile2="$kopf['zeile2']" :unter="$kopf['zeile3']">
            <button type="button" class="flex h-11 w-11 items-center justify-center text-white lg:hidden" x-on:click="menue = !menue" :aria-expanded="menue" aria-label="Menü">
                <svg x-show="!menue" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="menue" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </x-anstoss>
        {{-- Reiter: am PC als Leiste, am Handy als aufklappbares Menue --}}
        <nav class="bg-nacht text-white" aria-label="Hauptmenü">
            <ul class="mx-auto hidden max-w-6xl flex-wrap items-stretch px-[4%] lg:flex">
                @foreach ($reiter as $r)
                    <li><a href="{{ $r['url'] }}" class="block border-b-4 px-3 py-3 text-xs xl:px-4 font-bold uppercase tracking-label {{ $r['aktiv'] ? 'border-rot' : 'border-transparent text-white/75 hover:text-white' }}" @if ($r['aktiv']) aria-current="page" @endif>{{ $r['name'] }}</a></li>
                @endforeach
                <li class="ml-auto"><a href="{{ route('start') }}" class="flex h-full items-center gap-2 px-4 text-xs font-bold uppercase tracking-label text-white/75 hover:text-white" data-login>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                    {{ $eingeloggt ? 'Zum OK-Tool' : 'Login' }}</a></li>
            </ul>
            <ul x-show="menue" x-cloak x-collapse class="divide-y divide-white/10 lg:hidden">
                @foreach ($reiter as $r)
                    <li><a href="{{ $r['url'] }}" class="flex items-center gap-3 px-[6%] py-4 text-sm font-bold uppercase tracking-label {{ $r['aktiv'] ? 'text-white' : 'text-white/75' }}"><span class="h-4 w-1 {{ $r['aktiv'] ? 'bg-rot' : 'bg-transparent' }}"></span>{{ $r['name'] }}</a></li>
                @endforeach
                <li><a href="{{ route('start') }}" class="flex items-center gap-3 px-[6%] py-4 text-sm font-bold uppercase tracking-label text-white/75"><span class="h-4 w-1"></span>{{ $eingeloggt ? 'Zum OK-Tool' : 'Login' }}</a></li>
            </ul>
        </nav>
    </div>

    @if ($band['aktiv'] && $band['text'])
        <div class="bg-gelb text-nacht" data-ankuendigung>
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-1 px-[6%] py-2.5 md:px-[4%]">
                <p class="text-sm font-bold">{{ $band['text'] }}</p>
                @if ($band['link'])
                    <a href="{{ $band['link'] }}" class="text-xs font-bold uppercase tracking-label underline underline-offset-4" @if (str_starts_with($band['link'], 'http')) target="_blank" rel="noopener" @endif>{{ $band['linktext'] ?: 'Mehr erfahren' }}</a>
                @endif
            </div>
        </div>
    @endif

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-12 border-t border-nacht/10 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-[6%] py-5 md:px-[4%]">
            <span class="flex items-center gap-2"><span class="h-4 w-1 bg-rot"></span><span class="label">Hauptsponsor</span></span>
            @if ($haupt?->logo_pfad)
                <a @if ($haupt->url) href="{{ $haupt->url }}" target="_blank" rel="noopener" @endif><img src="{{ route('webseite.logo', $haupt) }}" alt="{{ $haupt->name }}" class="h-10 w-auto max-w-[200px] object-contain"></a>
            @else
                <img src="{{ asset('img/raiffeisen-logo.svg') }}" alt="Raiffeisenbank Regio Altnau" class="h-10 w-auto">
            @endif
        </div>
        <div class="bg-nacht py-4 text-[11px] text-white/70">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-[6%] md:px-[4%]">
                <span>{{ $kopf['fuss'] }}</span>
                @if ($social)
                    <ul class="flex flex-wrap items-center gap-1" data-social>
                        @foreach ($social as $netz => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="flex h-10 w-10 items-center justify-center text-white/80 hover:bg-white/10 hover:text-white" aria-label="{{ \App\Support\Webseite::SOCIAL[$netz][0] }}" title="{{ \App\Support\Webseite::SOCIAL[$netz][0] }}">@include('webseite._social', ['netz' => $netz])</a></li>
                        @endforeach
                    </ul>
                @endif
                <span class="flex flex-wrap gap-x-4 gap-y-1">
                    @foreach ($recht as $r)<a href="{{ $r['url'] }}" class="hover:text-white" data-recht>{{ $r['name'] }}</a>@endforeach
                    <a href="{{ route('start') }}" class="hover:text-white">{{ $eingeloggt ? 'Zum OK-Tool' : 'Login OK' }}</a>
                </span>
            </div>
        </div>
    </footer>
</body>
</html>
