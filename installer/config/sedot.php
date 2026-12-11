<?php



return [
    // Lokasi program bantu. Default: file di folder bin/ project, kalau tidak ada pakai yang di PATH.
    'ytdlp' => env('YTDLP_PATH', file_exists(base_path('bin/yt-dlp.exe')) ? base_path('bin/yt-dlp.exe') : (file_exists(base_path('bin/yt-dlp')) ? base_path('bin/yt-dlp') : 'yt-dlp')),
    'ffmpeg' => env('FFMPEG_PATH', file_exists(base_path('bin/ffmpeg.exe')) ? base_path('bin') : null),


    // Public key iLoveAPI (aman ditaruh di halaman karena dibatasi domain galbim.my.id)
    'iloveapi_key' => env('ILOVEAPI_PUBLIC_KEY', ''),

    'categories' => [
        'atur' => 'Atur PDF',
        'optimalkan' => 'Optimalkan',
        'konversi' => 'Konversi',
        'edit' => 'Edit PDF',
        'keamanan' => 'Keamanan',
        'gambar' => 'Gambar',
    ],

    // engine: js = diproses di browser, office = diproses LibreOffice di server
    'tools' => [
        'gabung-pdf' => ['cat' => 'atur', 'icon' => '📎', 'name' => 'Gabung PDF', 'desc' => 'Satukan beberapa PDF jadi satu file sesuai urutan.', 'accept' => '.pdf', 'multiple' => true, 'engine' => 'js'],
        'pisah-pdf' => ['cat' => 'atur', 'icon' => '✂️', 'name' => 'Pisah PDF', 'desc' => 'Ambil halaman tertentu jadi file PDF baru.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'atur-pdf' => ['cat' => 'atur', 'icon' => '🗂️', 'name' => 'Atur & hapus halaman', 'desc' => 'Urutkan ulang, putar, atau hapus halaman.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'putar-pdf' => ['cat' => 'atur', 'icon' => '🔄', 'name' => 'Putar PDF', 'desc' => 'Putar semua halaman 90°, 180°, atau 270°.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'potong-pdf' => ['cat' => 'atur', 'icon' => '📐', 'name' => 'Potong PDF', 'desc' => 'Pangkas margin halaman PDF.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],

        'kompres-pdf' => ['cat' => 'optimalkan', 'icon' => '🗜️', 'name' => 'Kompres PDF', 'desc' => 'Perkecil ukuran PDF (halaman diubah jadi gambar).', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'ocr-pdf' => ['cat' => 'optimalkan', 'icon' => '🔍', 'name' => 'OCR PDF', 'desc' => 'Baca teks dari PDF hasil scan jadi file teks.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],

        'jpg-ke-pdf' => ['cat' => 'konversi', 'icon' => '🖼️', 'name' => 'JPG ke PDF', 'desc' => 'Ubah JPG, PNG, atau WEBP jadi satu PDF.', 'accept' => 'image/jpeg,image/png,image/webp', 'multiple' => true, 'engine' => 'js'],
        'pdf-ke-jpg' => ['cat' => 'konversi', 'icon' => '🧾', 'name' => 'PDF ke JPG', 'desc' => 'Setiap halaman PDF jadi gambar JPG.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'pdf-ke-markdown' => ['cat' => 'konversi', 'icon' => '📝', 'name' => 'PDF ke Markdown', 'desc' => 'Ambil teks PDF jadi file .md yang rapi.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'word-ke-pdf' => ['cat' => 'konversi', 'icon' => '📘', 'name' => 'Word ke PDF', 'desc' => 'Ubah dokumen Word jadi PDF.', 'accept' => '.doc,.docx,.odt,.rtf', 'multiple' => false, 'engine' => 'js'],
        'excel-ke-pdf' => ['cat' => 'konversi', 'icon' => '📗', 'name' => 'Excel ke PDF', 'desc' => 'Ubah XLS/XLSX jadi PDF.', 'accept' => '.xls,.xlsx,.ods,.csv', 'multiple' => false, 'engine' => 'js'],
        'ppt-ke-pdf' => ['cat' => 'konversi', 'icon' => '📙', 'name' => 'PowerPoint ke PDF', 'desc' => 'Ubah presentasi PowerPoint jadi PDF.', 'accept' => '.ppt,.pptx,.odp', 'multiple' => false, 'engine' => 'js'],
        'html-ke-pdf' => ['cat' => 'konversi', 'icon' => '🌐', 'name' => 'HTML ke PDF', 'desc' => 'Ubah file halaman web (.html) jadi PDF.', 'accept' => '.html,.htm', 'multiple' => false, 'engine' => 'js'],
        'pdf-ke-word' => ['cat' => 'konversi', 'icon' => '📄', 'name' => 'PDF ke Word', 'desc' => 'Ambil teks PDF jadi DOCX yang bisa diedit.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],

        'edit-pdf' => ['cat' => 'edit', 'icon' => '✏️', 'name' => 'Edit PDF', 'desc' => 'Tambahkan teks di mana saja pada halaman.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'tanda-tangan' => ['cat' => 'edit', 'icon' => '🖊️', 'name' => 'Tanda tangan PDF', 'desc' => 'Gambar tanda tanganmu lalu tempel ke PDF.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'tanda-air' => ['cat' => 'edit', 'icon' => '💧', 'name' => 'Tanda air', 'desc' => 'Tambahkan teks watermark miring di tiap halaman.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'nomor-halaman' => ['cat' => 'edit', 'icon' => '#️⃣', 'name' => 'Nomor halaman', 'desc' => 'Beri nomor halaman otomatis.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],

        'samarkan-pdf' => ['cat' => 'keamanan', 'icon' => '⬛', 'name' => 'Samarkan PDF', 'desc' => 'Tutup kata sensitif dengan kotak hitam permanen.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'bandingkan-pdf' => ['cat' => 'keamanan', 'icon' => '🆚', 'name' => 'Bandingkan PDF', 'desc' => 'Lihat baris yang berubah di antara dua PDF.', 'accept' => '.pdf', 'multiple' => true, 'engine' => 'js'],

        'ubah-gambar' => ['cat' => 'gambar', 'icon' => '🔁', 'name' => 'Ubah format gambar', 'desc' => 'JPG, JPEG, PNG, WEBP bolak-balik.', 'accept' => 'image/*', 'multiple' => true, 'engine' => 'js'],
        'kompres-gambar' => ['cat' => 'gambar', 'icon' => '📉', 'name' => 'Kompres gambar', 'desc' => 'Perkecil ukuran file gambar.', 'accept' => 'image/*', 'multiple' => true, 'engine' => 'js'],
    ],
];
