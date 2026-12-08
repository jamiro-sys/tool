{{-- Kacheln wie auf fcmuensterlingen.ch: hellgraue Flaeche, rotes Symbol, Titel in Rot, darunter «Mehr lesen» --}}
@php $kacheln = collect((array) $b->wert('kacheln', []))->filter(fn ($k) => trim((string) ($k['titel'] ?? '')) !== '')->values(); $titel = trim((string) $b->wert('titel')); @endphp
@if ($kacheln->isNotEmpty())
    <div data-kacheln>
        @if ($titel !== '')<h2 class="titel mb-5 text-2xl sm:text-3xl">{{ $titel }}</h2>@endif
        <ul class="grid gap-4 sm:gap-6 {{ ['1' => '', '2' => 'sm:grid-cols-2', '3' => 'sm:grid-cols-3', '4' => 'sm:grid-cols-2 lg:grid-cols-4'][(string) $kacheln->count()] }}">
            @foreach ($kacheln as $k)
                @php $link = trim((string) ($k['link'] ?? '')); $extern = (bool) preg_match('#^https?://#i', $link); @endphp
                <li>
                    <{{ $link !== '' ? 'a' : 'div' }} @if ($link !== '') href="{{ $link }}" @if ($extern) target="_blank" rel="noopener" @endif @endif class="group flex h-full flex-col items-center bg-kreide px-5 py-5 text-center sm:py-7 {{ $link !== '' ? 'hover:bg-rot-hell' : '' }}" data-kachel>
                        <span class="text-rot">@include('admin.bausteine._symbol', ['name' => $k['symbol'] ?? 'info', 'klasse' => 'h-10 w-10 sm:h-14 sm:w-14'])</span>
                        <span class="mt-3 font-titel sm:mt-4 text-lg font-bold uppercase text-rot [overflow-wrap:anywhere] sm:text-xl">{{ $k['titel'] }}</span>
                        @if ($link !== '')<span class="mt-2 text-base text-rot sm:mt-3 group-hover:underline group-hover:underline-offset-4">{{ trim((string) ($k['linktext'] ?? '')) ?: 'Mehr lesen' }} ›</span>@endif
                    </{{ $link !== '' ? 'a' : 'div' }}>
                </li>
            @endforeach
        </ul>
    </div>
@endif
