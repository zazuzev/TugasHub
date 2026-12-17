<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Validasi isi file di server. Tidak mempercayai MIME atau nama dari browser:
 * ekstensi harus dikenal, dan tanda tangan (magic bytes) isi file harus cocok dengan ekstensinya.
 */
class SubmissionFileInspector
{
    /** MIME kanonik yang disimpan dan dikirim saat unduh (bukan dari browser). */
    private const MIME = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'zip' => 'application/zip',
    ];

    /** Berkas wajib di dalam paket OOXML agar zip biasa yang diganti namanya ditolak. */
    private const OOXML_MARKER = ['docx' => 'word/document.xml', 'pptx' => 'ppt/presentation.xml', 'xlsx' => 'xl/workbook.xml'];

    private const OLE = ['doc', 'ppt', 'xls'];

    public function extensionOf(UploadedFile $file): string
    {
        return Str::lower($file->getClientOriginalExtension());
    }

    public function canonicalMime(string $extension): string
    {
        return self::MIME[$extension] ?? 'application/octet-stream';
    }

    public function matchesContent(UploadedFile $file, string $extension): bool
    {
        $path = $file->getRealPath();
        if (! $path || ! isset(self::MIME[$extension])) {
            return false;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }
        $head = (string) fread($handle, 8);
        fclose($handle);

        if ($extension === 'pdf') {
            return str_starts_with($head, '%PDF-');
        }

        if (in_array($extension, self::OLE, true)) {
            return str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        }

        if (! str_starts_with($head, "PK\x03\x04")) {
            return false;
        }

        if ($extension === 'zip') {
            return true;
        }

        return $this->hasZipEntry($path, self::OOXML_MARKER[$extension]);
    }

    private function hasZipEntry(string $path, string $entry): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }
        $found = $zip->locateName($entry) !== false && $zip->locateName('[Content_Types].xml') !== false;
        $zip->close();

        return $found;
    }

    /** Nama untuk tampilan dan header unduhan: tanpa path dan karakter kontrol, maksimal 150 karakter. */
    public function displayName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '_', $name) ?? '';
        $name = trim(mb_substr($name, 0, 150));

        return $name !== '' ? $name : 'berkas';
    }
}
