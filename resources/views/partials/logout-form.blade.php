{{-- Keluar hanya lewat POST + CSRF, tidak lewat tautan GET (K10, K18). --}}
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <x-ui.button type="submit" variant="ghost" aria-label="Keluar" class="w-full">
        <x-ui.icons.arrow-right-start-on-rectangle class="size-5 shrink-0" />
        <span @class(['md:hidden xl:inline' => $rail])>Keluar</span>
    </x-ui.button>
</form>
