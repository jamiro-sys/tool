<x-webseite :titel="\App\Support\Webseite::name('kontakt')">
    @include('webseite._kopf', ['ueber' => 'OK Raiffeisen-Hallencup', 'titel' => \App\Support\Webseite::name('kontakt')])
    <section class="mx-auto max-w-6xl px-[6%] md:px-[4%]">
        @if (! $text && ! $email)
            <p class="border-l-4 border-gelb bg-white px-5 py-4 text-sm">Die Kontaktangaben folgen.</p>
        @else
            <div class="max-w-2xl border-l-4 border-rot bg-white p-5 sm:p-6">
                @if ($text)<div class="webtext">{{ \App\Support\Textformat::html($text) }}</div>@endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="knopf-rot mt-5">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14"/><path d="M3 7l9 6 9-6"/></svg>
                        {{ $email }}</a>
                @endif
            </div>
        @endif
    </section>
</x-webseite>
