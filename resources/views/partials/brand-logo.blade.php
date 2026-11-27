{{-- Logo resmi Wulita. 'full' = logo penuh dengan rasio aslinya (tanpa crop); 'icon' = kura-kura saja;
     'sidebar' = ikon saat sidebar menyempit, logo penuh dari lebar xl. --}}
@php
    $logoFull = asset('images/logo-wulita.png');
    $logoIcon = asset('images/ikon-wulita.png');
@endphp

@if ($variant === 'icon')
    <img src="{{ $logoIcon }}" width="566" height="566" alt="Wulita Handmade" decoding="async" class="size-10">
@elseif ($variant === 'sidebar')
    {{-- Sempit: ikon persegi. xl: logo penuh; ukuran ikon dilepas agar rasio logo tidak terpotong. --}}
    <picture class="block size-10 xl:size-auto xl:w-36">
        <source media="(min-width: 80rem)" srcset="{{ $logoFull }}" width="991" height="822">
        <img
            src="{{ $logoIcon }}"
            width="566"
            height="566"
            alt="Wulita Handmade"
            decoding="async"
            class="size-full object-contain xl:h-auto"
        >
    </picture>
@else
    <img
        src="{{ $logoFull }}"
        width="991"
        height="822"
        alt="Wulita Handmade"
        decoding="async"
        class="h-auto w-full"
    >
@endif
