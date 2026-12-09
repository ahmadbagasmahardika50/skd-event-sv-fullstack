<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SecureUploadService
{
    private const MIME_TO_EXT = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    /**
     * Simpan poster event ke disk 'public' (tetap kompatibel dengan poster_data).
     */
    public function storePoster(UploadedFile $file): array
    {
        $safeName = $this->prepareSafeFilename(
            $file,
            ['image/jpeg', 'image/png', 'image/webp'],
            true,
            'poster'
        );

        $path = $file->storeAs('posters', $safeName, 'public');

        return [
            'poster_path' => $path,
            'poster_mime' => $file->getMimeType() ?: 'image/jpeg',
            'poster_data' => base64_encode(file_get_contents($file->getRealPath())),
        ];
    }

    /**
     * Simpan berkas internal panitia ke disk 'local' (storage/app/private - non-public).
     */
    public function storePrivateDocument(UploadedFile $file): array
    {
        $safeName = $this->prepareSafeFilename(
            $file,
            ['application/pdf'],
            false,
            'document'
        );

        $path = $file->storeAs('event-documents', $safeName, 'local');

        return [
            'document_path' => $path,
            'document_mime' => $file->getMimeType() ?: 'application/pdf',
        ];
    }

    private function prepareSafeFilename(
        UploadedFile $file,
        array $allowedMimes,
        bool $mustBeImage,
        string $fieldName
    ): string {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $fieldName => ['File gagal diunggah atau korup.'],
            ]);
        }

        // 1. Cek MIME type asli dari magic bytes file
        $realMime = $file->getMimeType();
        if (! in_array($realMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                $fieldName => ['Tipe konten file tidak valid atau terindikasi dimanipulasi.'],
            ]);
        }

        // 2. Blokir double extension berbahaya (contoh: shell.php.jpg)
        $originalName = $file->getClientOriginalName();
        if (preg_match('/\.(php\d*|phtml|phar|exe|sh|bat|cmd|js|html?|svg)(\.|$)/i', $originalName)) {
            throw ValidationException::withMessages([
                $fieldName => ['Nama file mengandung ekstensi berbahaya yang dilarang.'],
            ]);
        }

        // 3. Pindai isi file dari sisipan script berbahaya (polyglot payload)
        $rawContent = file_get_contents($file->getRealPath());
        if (preg_match('/<\?php|<\?=|<script\b/i', $rawContent)) {
            throw ValidationException::withMessages([
                $fieldName => ['Upload ditolak: terdeteksi sisipan script berbahaya di dalam file.'],
            ]);
        }

        // 4. Pastikan struktur header gambar valid jika file adalah poster
        if ($mustBeImage && @getimagesize($file->getRealPath()) === false) {
            throw ValidationException::withMessages([
                $fieldName => ['File gambar rusak atau bukan file gambar yang valid.'],
            ]);
        }

        // 5. Rename acak dengan UUID + ekstensi dari whitelist MIME server
        $safeExtension = self::MIME_TO_EXT[$realMime];

        return Str::uuid()->toString() . '.' . $safeExtension;
    }
}