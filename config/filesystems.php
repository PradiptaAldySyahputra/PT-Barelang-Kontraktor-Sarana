<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    // Batas unggah nota (KB). Dibaca lewat config() agar tetap jalan setelah config:cache.
    'nota_maks_ukuran_kb' => (int) env('NOTA_MAKS_UKURAN_KB', 25600),

    // Batas jumlah nota (kartu isian) per pengiriman sekaligus. Tanpa batas,
    // berkas tumpuk/sesi panjang bisa membludak jumlah baris yang disimpan
    // sekaligus dan memperlambat arsip (O-4 / MASTER-PLAN).
    'nota_maks_jumlah_nota' => (int) env('NOTA_MAKS_JUMLAH_NOTA', 100),

    // Batas unduhan Arsip Nota (.zip). Tanpa batas, satu klik bisa membungkus
    // ribuan berkas (1,3 GB di data uji) dan menahan proses lama.
    'arsip_zip_maks_berkas' => (int) env('ARSIP_ZIP_MAKS_BERKAS', 1000),
    'arsip_zip_maks_byte' => (int) env('ARSIP_ZIP_MAKS_BYTE', 500 * 1024 * 1024),
    'backup_path' => env('STORAGE_BACKUP_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        /*
        |----------------------------------------------------------------------
        | DISK `nota` - PRIVAT, khusus berkas nota & bukti keuangan
        |----------------------------------------------------------------------
        |
        | ⚠️ TEMUAN AUDIT KEAMANAN (26 Sep 2026) - JANGAN digabung ke `public`:
        | Sebelumnya nota disimpan di disk `public` (storage/app/public) yang
        | disajikan langsung lewat symlink `public/storage`. Akibatnya SEMUA
        | nota (175 berkas, 536 MB) bisa diunduh SIAPA PUN TANPA LOGIN:
        |
        |     GET /storage/uang_keluar/xxx.pdf  ->  200
        |
        | Nota memuat harga material, pembayaran subkon, dan gaji karyawan.
        | Sekarang disimpan di luar `public` dan hanya bisa dibaca lewat rute
        | ber-otentikasi `/admin/nota/{path}` (lihat routes/web.php).
        |
        | Disk ini TIDAK punya 'url' - memang tidak boleh diakses langsung.
        */
        'nota' => [
            'driver' => 'local',
            'root' => env('STORAGE_NOTA_PATH', storage_path('app/nota')),
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            /*
            | URL RELATIF - SENGAJA, JANGAN diganti jadi absolut.
            |
            | Kalau diisi absolut (mis. APP_URL + '/storage'), maka SEMUA tautan
            | gambar & PDF nota akan menunjuk ke host itu saja. Aplikasi ini
            | diakses dari DUA alamat: ngrok (saat pengembangan) dan IP LAN
            | server kantor (saat dipakai admin). Satu URL absolut pasti salah
            | di salah satu tempat → gambar nota RUSAK.
            |
            | URL relatif '/storage/...' otomatis mengikuti alamat yang sedang
            | dibuka admin, jadi benar di ngrok, LAN, maupun localhost.
            | Diubah hanya kalau aset memang dilayani dari domain lain (CDN):
            | isi FILESYSTEM_PUBLIC_URL di .env.
            */
            'url' => env('FILESYSTEM_PUBLIC_URL', '/storage'),
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
