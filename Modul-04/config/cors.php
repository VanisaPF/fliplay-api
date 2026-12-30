<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
|
| Dibutuhkan ketika client (React/Vue/dll) dan API berjalan di ORIGIN berbeda,
| mis. frontend http://localhost:5173 dan API http://127.0.0.1:8000
| (origin = scheme + host + port). Browser lalu mengirim preflight (OPTIONS)
| dan hanya meneruskan response jika origin client diizinkan di sini.
|
| Postman dan curl bukan browser, jadi tidak terkena aturan CORS.
|
| Daftar origin diatur lewat .env agar mudah diganti per environment:
|     CORS_ALLOWED_ORIGINS=http://localhost:5173,http://localhost:3000
|
*/

return [

    // Hanya endpoint API yang diberi header CORS.
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    // Sengaja bukan ['*'] agar hanya frontend yang dikenal yang boleh memakai API di browser.
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', env(
            'CORS_ALLOWED_ORIGINS',
            'http://localhost:5173,http://127.0.0.1:5173,http://localhost:3000,http://127.0.0.1:3000'
        ))
    ))),

    'allowed_origins_patterns' => [],

    // Authorization = Bearer token, Content-Type = JSON, X-Requested-With = AJAX
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With'],

    'exposed_headers' => [],

    // Browser boleh menyimpan hasil preflight selama 1 jam
    'max_age' => 3600,

    // JWT dikirim lewat header Authorization (bukan cookie), jadi credentials tidak diperlukan.
    // Mengaktifkan ini mewajibkan origin spesifik (tidak boleh '*') dan hanya perlu untuk
    // autentikasi berbasis cookie/session.
    'supports_credentials' => false,

];
