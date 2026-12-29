<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies (reverse proxy / load balancer)
    |--------------------------------------------------------------------------
    |
    | Di Render, request masuk melalui reverse proxy sehingga header
    | X-Forwarded-Proto/Host/For dipakai untuk mendeteksi HTTPS dan IP asli.
    | Isi TRUSTED_PROXIES dengan daftar IP/CIDR dipisah koma bila proxy Anda
    | punya alamat tetap, atau "*" bila seluruh trafik hanya bisa masuk lewat
    | proxy platform (seperti di Render). Kosong = tidak memercayai proxy mana pun.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
