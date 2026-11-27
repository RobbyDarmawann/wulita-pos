@include('partials.error-page', [
    'code' => 500,
    'title' => 'Terjadi kesalahan pada server',
    'message' => 'Permintaan Anda belum dapat diproses. Coba lagi beberapa saat lagi; '
        . 'bila berulang, hubungi pemilik toko.',
])
