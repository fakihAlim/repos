<?php

return [
    'campus_name' => env('REPOSITORY_CAMPUS_NAME', 'Universitas Universal'),
    'repository_name' => env('REPOSITORY_NAME', 'Repository Kampus'),
    'oai_base_url' => env('REPOSITORY_OAI_URL', env('APP_URL', 'http://localhost').'/oai-pmh'),
    'admin_email' => env('REPOSITORY_ADMIN_EMAIL', 'perpustakaan@uvers.ac.id'),

    'storage_disk' => env('REPOSITORY_PRIVATE_DISK', 'private'),
    'max_pdf_size_kb' => (int) env('REPOSITORY_MAX_PDF_KB', 20480),
    'max_pdf_pages' => (int) env('REPOSITORY_MAX_PDF_PAGES', 300),
    'admin_ip_whitelist' => env('ADMIN_IP_WHITELIST', ''),

    'pdftoppm_bin' => env('PDFTOPPM_BIN', 'pdftoppm'),
    'pdfinfo_bin' => env('PDFINFO_BIN', 'pdfinfo'),
    'ghostscript_bin' => env('GHOSTSCRIPT_BIN', ''),
    'render_dpi' => (int) env('REPOSITORY_RENDER_DPI', 100),
    'webp_quality' => (int) env('REPOSITORY_WEBP_QUALITY', 72),

    'signed_url_ttl_seconds' => 60,

    'letter_code' => env('REPOSITORY_LETTER_CODE', 'REPO-PERPUS'),
    'certificate_signer_name' => env('REPOSITORY_SIGNER_NAME', 'Kepala Perpustakaan Pusat'),
    'certificate_signer_nip' => env('REPOSITORY_SIGNER_NIP', '197804122005011002'),

    'academic_api' => [
        'mode' => env('ACADEMIC_API_MODE', 'mock'), // 'live' or 'mock'
        'base_url' => env('ACADEMIC_API_URL', 'https://api.kampus.ac.id/v1'),
        'token' => env('ACADEMIC_API_TOKEN', ''),
        'timeout' => (int) env('ACADEMIC_API_TIMEOUT', 5),
        'cache_ttl_seconds' => 86400,
        'ip_whitelist' => env('ACADEMIC_API_IP_WHITELIST', ''),
    ],
];
