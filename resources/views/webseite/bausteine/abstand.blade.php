{{-- Abstand, auf Wunsch mit feiner Linie --}}
@php $h = ['klein' => 'h-2', 'mittel' => 'h-8', 'gross' => 'h-20'][$b->wert('groesse', 'mittel')] ?? 'h-8'; @endphp
<div class="flex {{ $h }} items-center" aria-hidden="true" data-abstand>@if ($b->wert('linie'))<span class="block h-0 w-full border-t-2 {{ in_array($b->hintergrund, ['nacht', 'rot'], true) ? 'border-white/40' : 'border-nacht/15' }}"></span>@endif</div>
