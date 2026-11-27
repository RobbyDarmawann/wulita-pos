{{-- Logo resmi Wulita. 'full' = logo penuh (dipotong lewat CSS agar teks terbaca, berkas asli tidak diubah);
     'icon' = kura-kura saja; 'sidebar' = ikon saat sidebar menyempit, logo penuh dari lebar xl. --}}
@php
    $logoFull = asset('images/logo-wulita.png');
    $logoIcon = asset('images/ikon-wulita.png');
@endphp

@if ($variant === 'icon')
    <img src="{{ $logoIcon }}" width="566" height="566" alt="Wulita Handmade" decoding="async" class="size-10">
@elseif ($variant === 'sidebar')
    <picture class="block size-10 xl:h-auto xl:w-36">
        <source media="(min-width: 80rem)" srcset="{{ $logoFull }}">
        <img
            src="{{ $logoIcon }}"
            width="566"
            height="566"
            alt="Wulita Handmade"
            decoding="async"
            class="size-full object-contain xl:aspect-4/3 xl:rounded-lg xl:object-cover"
        >
    </picture>
@else
    <img
        src="{{ $logoFull }}"
        width="1628"
        height="1714"
        alt="Wulita Handmade"
        decoding="async"
        class="aspect-4/3 w-full rounded-lg object-cover"
    >
@endif
