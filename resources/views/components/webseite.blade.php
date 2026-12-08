@props(['titel' => null, 'beschreibung' => null, 'seoTitel' => null, 'ohneSponsorband' => false])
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
<body class="flex min-h-screen flex-col bg-white" data-webseite>
    <div x-data="{ menue: false }" class="sticky top-0 z-30">
        @if ($kopf['stil'] === 'anstoss')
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
                        <li><a href="{{ $r['url'] }}" class="block border-b-4 px-3 py-3 font-titel text-xs font-bold uppercase tracking-label xl:px-4 {{ $r['aktiv'] ? 'border-rot' : 'border-transparent text-white/75 hover:text-white' }}" @if ($r['aktiv']) aria-current="page" @endif>{{ $r['name'] }}</a></li>
                    @endforeach
                    <li class="ml-auto"><a href="{{ route('start') }}" class="flex h-full items-center gap-2 px-4 font-titel text-xs font-bold uppercase tracking-label text-white/75 hover:text-white" data-login>
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                        {{ $eingeloggt ? 'Zum OK-Tool' : 'Login' }}</a></li>
                </ul>
                <ul x-show="menue" x-cloak x-collapse class="divide-y divide-white/10 lg:hidden">
                    @foreach ($reiter as $r)
                        <li><a href="{{ $r['url'] }}" class="flex items-center gap-3 px-[6%] py-4 font-titel text-sm font-bold uppercase tracking-label {{ $r['aktiv'] ? 'text-white' : 'text-white/75' }}"><span class="h-4 w-1 {{ $r['aktiv'] ? 'bg-rot' : 'bg-transparent' }}"></span>{{ $r['name'] }}</a></li>
                    @endforeach
                    <li><a href="{{ route('start') }}" class="flex items-center gap-3 px-[6%] py-4 font-titel text-sm font-bold uppercase tracking-label text-white/75"><span class="h-4 w-1"></span>{{ $eingeloggt ? 'Zum OK-Tool' : 'Login' }}</a></li>
                </ul>
            </nav>
        @else
            {{-- Kopf wie fcmuensterlingen.ch: schmales rotes Band, weisse Leiste mit Vereinslogo links und Menue rechts.
                 Bei vielen Reitern erscheint die Leiste erst ab breiten Bildschirmen, sonst das Menuesymbol (nie zweizeilig). --}}
            @php $viele = count($reiter) > 5 || collect($reiter)->sum(fn ($r) => mb_strlen($r['name'])) > 50; @endphp
            <div class="h-2.5 bg-rot sm:h-3.5" aria-hidden="true"></div>
            <header class="border-b border-nacht/10 bg-white" data-kopf="verein">
                <div class="mx-auto flex h-[68px] max-w-6xl items-center gap-4 px-[6%] md:px-[4%] lg:h-[92px]">
                    <a href="{{ route('webseite.start') }}" class="flex shrink-0 items-center gap-3" aria-label="Zur Startseite">
                        <img src="{{ asset('img/fcm-logo-rot.svg') }}" alt="FC Münsterlingen" class="h-11 w-11 lg:h-16 lg:w-16">
                        <span class="flex flex-col font-titel font-bold uppercase leading-none">
                            <span class="text-[9px] tracking-weit text-nacht lg:text-[10px]">{{ $kopf['zeile1'] }}</span>
                            <span class="mt-0.5 text-lg text-rot lg:text-2xl">{{ $kopf['zeile2'] }}</span>
                        </span>
                    </a>
                    <nav class="ml-auto hidden {{ $viele ? 'xl:block' : 'lg:block' }}" aria-label="Hauptmenü">
                        <ul class="flex flex-nowrap items-center justify-end whitespace-nowrap">
                            @foreach ($reiter as $r)
                                <li><a href="{{ $r['url'] }}" class="block border-b-2 py-2 font-titel font-bold uppercase {{ $viele ? 'px-2 text-[14px] 2xl:px-3 2xl:text-[15px]' : 'px-2.5 text-[15px] xl:px-3.5' }} {{ $r['aktiv'] ? 'border-rot text-rot' : 'border-transparent text-nacht hover:text-rot' }}" @if ($r['aktiv']) aria-current="page" @endif>{{ $r['name'] }}</a></li>
                            @endforeach
                            <li><a href="{{ route('start') }}" class="ml-2 flex items-center gap-1.5 border border-nacht/20 px-3 py-1.5 font-titel text-[11px] font-bold uppercase tracking-label text-schiefer hover:border-rot hover:text-rot" data-login>
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                                {{ $eingeloggt ? 'OK-Tool' : 'Login' }}</a></li>
                        </ul>
                    </nav>
                    <button type="button" class="-mr-2 ml-auto flex h-11 w-11 items-center justify-center text-nacht {{ $viele ? 'xl:hidden' : 'lg:hidden' }}" x-on:click="menue = !menue" :aria-expanded="menue" aria-label="Menü">
                        <svg x-show="!menue" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        <svg x-show="menue" x-cloak class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <nav x-show="menue" x-cloak x-collapse class="border-t border-nacht/10 {{ $viele ? 'xl:hidden' : 'lg:hidden' }}" aria-label="Menü">
                    <ul class="divide-y divide-nacht/10">
                        @foreach ($reiter as $r)
                            <li><a href="{{ $r['url'] }}" class="flex items-center gap-3 px-[6%] py-4 font-titel text-base font-bold uppercase {{ $r['aktiv'] ? 'text-rot' : 'text-nacht' }}"><span class="h-5 w-1 {{ $r['aktiv'] ? 'bg-rot' : 'bg-transparent' }}"></span>{{ $r['name'] }}</a></li>
                        @endforeach
                        <li><a href="{{ route('start') }}" class="flex items-center gap-3 px-[6%] py-4 font-titel text-sm font-bold uppercase tracking-label text-schiefer"><span class="h-5 w-1"></span>{{ $eingeloggt ? 'Zum OK-Tool' : 'Login OK' }}</a></li>
                    </ul>
                </nav>
            </header>
        @endif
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

    @php
        $kontaktSeite = collect($reiter)->firstWhere('url', route('webseite.kontakt'));
        $mitKontakt = $kopf['kontakt'] !== '' || $kopf['email'] !== '' || $kontaktSeite;
    @endphp
    {{-- Hauptsponsor ueber dem Fuss: rote Linie, Titel, Logo. Entfaellt, wenn die Seite die Sponsoren schon zeigt. --}}
    @unless ($ohneSponsorband)
    <section class="mt-16 border-t-2 border-rot bg-white" data-fuss-sponsor>
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-[6%] py-6 md:px-[4%] md:py-8">
            <h2 class="font-titel text-lg font-bold uppercase text-rot md:text-xl">Hauptsponsor</h2>
            @if ($haupt?->logo_pfad)
                <a @if ($haupt->url) href="{{ $haupt->url }}" target="_blank" rel="noopener" @endif><img src="{{ route('webseite.logo', $haupt) }}" alt="{{ $haupt->name }}" class="h-12 w-auto max-w-[220px] object-contain"></a>
            @else
                <img src="{{ asset('img/raiffeisen-logo.svg') }}" alt="Raiffeisenbank Regio Altnau" class="h-11 w-auto">
            @endif
        </div>
    </section>
    @else
        <div class="mt-16"></div>
    @endunless

    {{-- Fuss wie fcmuensterlingen.ch: rote Flaeche mit Logo, Kontakt und Social, darunter eine dunkle Zeile --}}
    <footer class="bg-rot text-white" data-fuss>
        <div class="mx-auto grid max-w-6xl gap-8 px-[6%] py-10 sm:grid-cols-3 md:px-[4%] md:py-12">
            <a href="{{ route('webseite.start') }}" class="block w-fit" aria-label="Zur Startseite"><img src="{{ asset('img/fcm-logo-negativ.svg') }}" alt="FC Münsterlingen" class="h-24 w-auto md:h-28"></a>
            @if ($mitKontakt)
                <div data-fuss-kontakt>
                    <h2 class="font-titel text-xl font-bold uppercase">Kontakt</h2>
                    @if ($kopf['kontakt'] !== '')<p class="mt-3 whitespace-pre-line leading-relaxed">{{ $kopf['kontakt'] }}</p>@endif
                    @if ($kopf['email'] !== '')<p class="mt-3"><a href="mailto:{{ $kopf['email'] }}" class="underline-offset-4 hover:underline [overflow-wrap:anywhere]">{{ $kopf['email'] }}</a></p>@endif
                    @if ($kontaktSeite)<p class="mt-1"><a href="{{ $kontaktSeite['url'] }}" class="underline-offset-4 hover:underline">{{ $kontaktSeite['name'] }}</a></p>@endif
                </div>
            @endif
            @if ($social)
                <div class="{{ $mitKontakt ? '' : 'sm:col-start-3' }}">
                    <h2 class="font-titel text-xl font-bold uppercase">Social</h2>
                    <ul class="-ml-2 mt-2 flex flex-wrap items-center gap-1" data-social>
                        @foreach ($social as $netz => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="flex h-12 w-12 items-center justify-center text-white hover:bg-white/10 [&_svg]:h-8 [&_svg]:w-8" aria-label="{{ \App\Support\Webseite::SOCIAL[$netz][0] }}" title="{{ \App\Support\Webseite::SOCIAL[$netz][0] }}">@include('webseite._social', ['netz' => $netz])</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        <div class="bg-nacht py-4 text-xs text-white/75">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-3 gap-y-2 px-[6%] md:px-[4%]">
                <span>© {{ now()->year }} {{ $kopf['fuss'] }}</span>
                @foreach ($recht as $r)<span class="text-white/30" aria-hidden="true">|</span><a href="{{ $r['url'] }}" class="hover:text-white" data-recht>{{ $r['name'] }}</a>@endforeach
                <span class="text-white/30" aria-hidden="true">|</span><a href="{{ route('start') }}" class="hover:text-white">{{ $eingeloggt ? 'Zum OK-Tool' : 'Login OK' }}</a>
            </div>
        </div>
    </footer>
</body>
</html>
