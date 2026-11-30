@props([
    'memberCode',
    'qrSvg',
    'caption' => 'Tunjukkan kode QR ini ke kasir saat berbelanja di toko.',
])

<div
    class="flex flex-col items-center gap-3 rounded-lg border border-wulita-border
        bg-wulita-surface-warm p-4 text-center"
>
    <p class="text-xs font-medium uppercase tracking-wide text-wulita-text-secondary">
        QR Identitas Member
    </p>
    <div class="rounded-lg border border-wulita-border bg-wulita-surface p-3">
        {!! $qrSvg !!} {{-- aman: SVG simple-qrcode dari kode server, bukan input pengguna (K6) --}}
    </div>
    <p class="text-xl font-bold tracking-wider text-wulita-dark">{{ $memberCode }}</p>
    <p class="text-xs text-wulita-text-secondary">{{ $caption }}</p>
</div>
