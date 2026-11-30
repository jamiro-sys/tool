@props(['titel' => null, 'beschreibung' => null])
@php
    $reiter = [
        'webseite.start' => 'Turniere',
        'webseite.spielplan' => 'Spielplan',
        'webseite.infos' => 'Infos',
        'webseite.sponsoren' => 'Sponsoren',
        'webseite.kontakt' => 'Kontakt',
    ];
    $haupt = \App\Models\Sponsor::where('hauptsponsor', true)->orderBy('sortierung')->first();
    $eingeloggt = auth()->check();
@endphp
<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#B8161C">
    <title>{{ $titel ? $titel.' | ' : '' }}Raiffeisen-Hallencup FC Münsterlingen</title>
    <meta name="description" content="{{ $beschreibung ?? 'Raiffeisen-Hallencup des FC Münsterlingen: Turniere, Spielplan, Infos und Sponsoren.' }}">
    <link rel="icon" href="/img/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/webseite.js'])
</head>
<body class="flex min-h-screen flex-col bg-kreide" data-webseite>
    <div x-data="{ menue: false }" class="sticky top-0 z-30">
        <x-anstoss :href="route('webseite.start')" unter="FC MÜNSTERLINGEN">
            <button type="button" class="flex h-11 w-11 items-center justify-center text-white md:hidden" x-on:click="menue = !menue" :aria-expanded="menue" aria-label="Menü">
                <svg x-show="!menue" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="menue" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </x-anstoss>
        {{-- Reiter: am PC als Leiste, am Handy als aufklappbares Menue --}}
        <nav class="bg-nacht text-white" aria-label="Hauptmenü">
            <ul class="mx-auto hidden max-w-6xl items-stretch px-[4%] md:flex">
                @foreach ($reiter as $route => $name)
                    <li><a href="{{ route($route) }}" class="block border-b-4 px-4 py-3 text-xs font-bold uppercase tracking-label {{ request()->routeIs($route) ? 'border-rot' : 'border-transparent text-white/75 hover:text-white' }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $name }}</a></li>
                @endforeach
                <li class="ml-auto"><a href="{{ route('start') }}" class="flex h-full items-center gap-2 px-4 text-xs font-bold uppercase tracking-label text-white/75 hover:text-white" data-login>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                    {{ $eingeloggt ? 'Zum OK-Tool' : 'Login' }}</a></li>
            </ul>
            <ul x-show="menue" x-cloak x-collapse class="divide-y divide-white/10 md:hidden">
                @foreach ($reiter as $route => $name)
                    <li><a href="{{ route($route) }}" class="flex items-center gap-3 px-[6%] py-4 text-sm font-bold uppercase tracking-label {{ request()->routeIs($route) ? 'text-white' : 'text-white/75' }}"><span class="h-4 w-1 {{ request()->routeIs($route) ? 'bg-rot' : 'bg-transparent' }}"></span>{{ $name }}</a></li>
                @endforeach
                <li><a href="{{ route('start') }}" class="flex items-center gap-3 px-[6%] py-4 text-sm font-bold uppercase tracking-label text-white/75"><span class="h-4 w-1"></span>{{ $eingeloggt ? 'Zum OK-Tool' : 'Login' }}</a></li>
            </ul>
        </nav>
    </div>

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
        <div class="bg-nacht py-3 text-[11px] text-white/70">
            <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-2 px-[6%] md:px-[4%]"><span>Raiffeisen-Hallencup | FC Münsterlingen</span><a href="{{ route('start') }}" class="hover:text-white">{{ $eingeloggt ? 'Zum OK-Tool' : 'Login OK' }}</a></div>
        </div>
    </footer>
</body>
</html>
