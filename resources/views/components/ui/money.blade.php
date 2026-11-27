@props(['amount'])

{{-- Satu-satunya tempat format Rupiah di PHP (S4): Rp150.500, tanpa spasi dan tanpa desimal. --}}
<span {{ $attributes->class('whitespace-nowrap') }}>{{ 'Rp' . number_format((int) $amount, 0, ',', '.') }}</span>
