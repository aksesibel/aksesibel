<?php

// Titik masuk Vercel (runtime vercel-php): teruskan semua request ke Laravel.
// Vercel menjalankan file ini sebagai /api/index.php, sehingga Laravel mengira
// aplikasi berada di sub-folder /api dan memotong awalan itu dari setiap URL
// (/api/fasilitas/peta terbaca /fasilitas/peta). Samakan dengan public/index.php
// agar route /api/* tetap utuh.
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__.'/../public/index.php';
