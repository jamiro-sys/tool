{{-- Bis zu vier Knoepfe --}}
@php $knoepfe = collect((array) $b->wert('knoepfe', []))->filter(fn ($k) => ($k['text'] ?? '') !== '' && ($k['link'] ?? '') !== ''); @endphp
@if ($knoepfe->isNotEmpty())
    <div class="flex flex-wrap gap-3 {{ $b->wert('ausrichtung') === 'mitte' ? 'justify-center' : '' }}">
        @foreach ($knoepfe as $k)
            <a href="{{ $k['link'] }}" class="{{ ['rot' => 'knopf-rot', 'nacht' => 'knopf-nacht', 'rahmen' => 'knopf-rahmen'][$k['stil'] ?? 'rot'] ?? 'knopf-rot' }}" @if (preg_match('#^https?://#i', $k['link'])) target="_blank" rel="noopener" @endif>{{ $k['text'] }}</a>
        @endforeach
    </div>
@endif
