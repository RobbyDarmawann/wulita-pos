// Satu-satunya tempat pemformatan Rupiah di sisi JavaScript (SKILL.md Bagian 4C S4).
export function formatRupiah(amount) {
    return 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(Number(amount) || 0));
}
