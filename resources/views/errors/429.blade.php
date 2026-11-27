@include('partials.error-page', [
    'code' => 429,
    'title' => 'Terlalu banyak permintaan',
    'message' => 'Permintaan terlalu sering dalam waktu singkat. Tunggu sebentar, lalu coba lagi.',
])
