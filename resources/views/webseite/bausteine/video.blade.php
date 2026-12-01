{{-- Video von YouTube (youtube-nocookie) oder Vimeo. Laedt erst nach Klick, vorher gehen keine Daten an den Anbieter. --}}
@php $v = \App\Support\Bausteine::video((string) $b->wert('url')); @endphp
@if ($v)
    <figure class="max-w-4xl" data-video="{{ $v['anbieter'] }}">
        @if (trim((string) $b->wert('titel')) !== '')<h2 class="titel mb-4 text-xl sm:text-2xl">{{ $b->wert('titel') }}</h2>@endif
        <div class="relative aspect-video w-full bg-nacht text-white" x-data="{ an: false }">
            <template x-if="an">
                <iframe src="{{ $v['embed'] }}" title="{{ $b->wert('titel') ?: 'Video' }}" class="absolute inset-0 h-full w-full" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </template>
            <button type="button" x-show="!an" x-on:click="an = true" class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-4 text-center hover:bg-white/5">
                <span class="flex h-14 w-14 items-center justify-center bg-rot sm:h-16 sm:w-16"><svg class="ml-1 h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg></span>
                <span class="text-xs font-bold uppercase tracking-label">{{ \App\Support\Bausteine::text($b, 'abspielen') }}</span>
                <span class="max-w-sm text-[11px] text-white/75">Beim Abspielen lädt {{ $v['anbieter'] }} das Video und erhält dabei Daten wie deine IP-Adresse.</span>
            </button>
        </div>
        @if (trim((string) $b->wert('text')) !== '')<figcaption class="pt-2 text-xs text-beton">{{ $b->wert('text') }}</figcaption>@endif
    </figure>
@endif
