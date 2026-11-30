{{-- Seitentitel der Webseite: Ueberzeile in Rot, grosser Titel --}}
<section class="mx-auto max-w-6xl px-[6%] pb-6 pt-10 md:px-[4%] md:pt-14">
    <p class="label text-rot">{{ $ueber }}</p>
    <h1 class="titel mt-2 text-4xl sm:text-5xl md:text-6xl">{{ $titel }}</h1>
    @isset($unter)<p class="mt-4 max-w-2xl text-base text-beton">{{ $unter }}</p>@endisset
</section>
