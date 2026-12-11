<?php



return [
    // Lokasi program bantu. Default: file di folder bin/ project, kalau tidak ada pakai yang di PATH.
    'ytdlp' => env('YTDLP_PATH', file_exists(base_path('bin/yt-dlp.exe')) ? base_path('bin/yt-dlp.exe') : (file_exists(base_path('bin/yt-dlp')) ? base_path('bin/yt-dlp') : 'yt-dlp')),
    'ffmpeg' => env('FFMPEG_PATH', file_exists(base_path('bin/ffmpeg.exe')) ? base_path('bin') : null),


    // Public key iLoveAPI (aman ditaruh di halaman karena dibatasi domain galbim.my.id)
    'iloveapi_key' => env('ILOVEAPI_PUBLIC_KEY', ''),

    // Alamat alat dalam bahasa Inggris => kunci internal
    'slugs' => [
        'merge-pdf' => 'gabung-pdf', 'split-pdf' => 'pisah-pdf', 'organize-pdf' => 'atur-pdf', 'rotate-pdf' => 'putar-pdf',
        'crop-pdf' => 'potong-pdf', 'compress-pdf' => 'kompres-pdf', 'ocr-pdf' => 'ocr-pdf', 'jpg-to-pdf' => 'jpg-ke-pdf',
        'pdf-to-jpg' => 'pdf-ke-jpg', 'pdf-to-markdown' => 'pdf-ke-markdown', 'word-to-pdf' => 'word-ke-pdf',
        'excel-to-pdf' => 'excel-ke-pdf', 'powerpoint-to-pdf' => 'ppt-ke-pdf', 'html-to-pdf' => 'html-ke-pdf',
        'pdf-to-word' => 'pdf-ke-word', 'edit-pdf' => 'edit-pdf', 'sign-pdf' => 'tanda-tangan', 'watermark-pdf' => 'tanda-air',
        'page-numbers' => 'nomor-halaman', 'redact-pdf' => 'samarkan-pdf', 'compare-pdf' => 'bandingkan-pdf',
        'convert-image' => 'ubah-gambar', 'compress-image' => 'kompres-gambar',
    ],

    'categories' => [
        'atur' => 'Organize PDF',
        'optimalkan' => 'Optimize',
        'konversi' => 'Convert',
        'edit' => 'Edit PDF',
        'keamanan' => 'Security',
        'gambar' => 'Images',
    ],

    // login => true: alat khusus pengguna yang sudah masuk (gratis, cukup daftar)
    // engine: js = diproses di browser, office = diproses LibreOffice di server
    'tools' => [
        'gabung-pdf' => ['cat' => 'atur', 'icon' => '📎', 'name' => 'Merge PDF', 'desc' => 'Combine multiple PDFs into one file, in order.', 'accept' => '.pdf', 'multiple' => true, 'engine' => 'js'],
        'pisah-pdf' => ['cat' => 'atur', 'icon' => '✂️', 'name' => 'Split PDF', 'desc' => 'Extract specific pages into a new PDF.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'atur-pdf' => ['cat' => 'atur', 'icon' => '🗂️', 'name' => 'Organize pages', 'desc' => 'Reorder, rotate, or delete pages.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'putar-pdf' => ['cat' => 'atur', 'icon' => '🔄', 'name' => 'Rotate PDF', 'desc' => 'Rotate all pages 90°, 180°, or 270°.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'potong-pdf' => ['cat' => 'atur', 'icon' => '📐', 'name' => 'Crop PDF', 'desc' => 'Trim the margins of PDF pages.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],

        'kompres-pdf' => ['cat' => 'optimalkan', 'icon' => '🗜️', 'name' => 'Compress PDF', 'desc' => 'Shrink PDF file size (pages become images).', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'ocr-pdf' => ['cat' => 'optimalkan', 'icon' => '🔍', 'name' => 'OCR PDF', 'desc' => 'Extract text from scanned PDFs into a text file.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],

        'jpg-ke-pdf' => ['cat' => 'konversi', 'icon' => '🖼️', 'name' => 'JPG to PDF', 'desc' => 'Convert JPG, PNG, or WEBP images into one PDF.', 'accept' => 'image/jpeg,image/png,image/webp', 'multiple' => true, 'engine' => 'js'],
        'pdf-ke-jpg' => ['cat' => 'konversi', 'icon' => '🧾', 'name' => 'PDF to JPG', 'desc' => 'Turn every PDF page into a JPG image.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],
        'pdf-ke-markdown' => ['cat' => 'konversi', 'icon' => '📝', 'name' => 'PDF to Markdown', 'desc' => 'Turn PDF text into a clean .md file.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'word-ke-pdf' => ['cat' => 'konversi', 'icon' => '📘', 'name' => 'Word to PDF', 'desc' => 'Convert Word documents to PDF.', 'accept' => '.doc,.docx,.odt,.rtf', 'multiple' => false, 'engine' => 'js'],
        'excel-ke-pdf' => ['cat' => 'konversi', 'icon' => '📗', 'name' => 'Excel to PDF', 'desc' => 'Convert XLS/XLSX spreadsheets to PDF.', 'accept' => '.xls,.xlsx,.ods,.csv', 'multiple' => false, 'engine' => 'js'],
        'ppt-ke-pdf' => ['cat' => 'konversi', 'icon' => '📙', 'name' => 'PowerPoint to PDF', 'desc' => 'Convert PowerPoint presentations to PDF.', 'accept' => '.ppt,.pptx,.odp', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'html-ke-pdf' => ['cat' => 'konversi', 'icon' => '🌐', 'name' => 'HTML to PDF', 'desc' => 'Convert web page files (.html) to PDF.', 'accept' => '.html,.htm', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'pdf-ke-word' => ['cat' => 'konversi', 'icon' => '📄', 'name' => 'PDF to Word', 'desc' => 'Turn PDF text into an editable DOCX.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],

        'edit-pdf' => ['cat' => 'edit', 'icon' => '✏️', 'name' => 'Edit PDF', 'desc' => 'Add text anywhere on a page.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'tanda-tangan' => ['cat' => 'edit', 'icon' => '🖊️', 'name' => 'Sign PDF', 'desc' => 'Draw your signature and place it on a PDF.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'tanda-air' => ['cat' => 'edit', 'icon' => '💧', 'name' => 'Watermark', 'desc' => 'Add a diagonal text watermark to every page.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'nomor-halaman' => ['cat' => 'edit', 'icon' => '#️⃣', 'name' => 'Page numbers', 'desc' => 'Add page numbers automatically.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js'],

        'samarkan-pdf' => ['cat' => 'keamanan', 'icon' => '⬛', 'name' => 'Redact PDF', 'desc' => 'Permanently black out sensitive words.', 'accept' => '.pdf', 'multiple' => false, 'engine' => 'js', 'login' => true],
        'bandingkan-pdf' => ['cat' => 'keamanan', 'icon' => '🆚', 'name' => 'Compare PDF', 'desc' => 'See which lines changed between two PDFs.', 'accept' => '.pdf', 'multiple' => true, 'engine' => 'js', 'login' => true],

        'ubah-gambar' => ['cat' => 'gambar', 'icon' => '🔁', 'name' => 'Convert images', 'desc' => 'Convert between JPG, JPEG, PNG, and WEBP.', 'accept' => 'image/*', 'multiple' => true, 'engine' => 'js'],
        'kompres-gambar' => ['cat' => 'gambar', 'icon' => '📉', 'name' => 'Compress images', 'desc' => 'Shrink image file size.', 'accept' => 'image/*', 'multiple' => true, 'engine' => 'js'],
    ],
];
