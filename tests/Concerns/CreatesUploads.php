<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;
use ZipArchive;

/** Pembuat file unggahan dengan isi nyata (tanda tangan valid) untuk test pengumpulan. */
trait CreatesUploads
{
    protected function pdfUpload(string $name = 'tugas.pdf', int $padKb = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%contoh\n".str_repeat('x', $padKb * 1024));
    }

    protected function oleUpload(string $name = 'tugas.doc'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 512));
    }

    protected function zipUpload(string $name = 'tugas.zip', array $entries = ['catatan.txt' => 'halo']): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $entry => $content) {
            $zip->addFromString($entry, $content);
        }
        $zip->close();

        return new UploadedFile($path, $name, 'application/octet-stream', null, true);
    }

    protected function ooxmlUpload(string $name = 'tugas.docx', string $marker = 'word/document.xml'): UploadedFile
    {
        return $this->zipUpload($name, ['[Content_Types].xml' => '<Types/>', $marker => '<doc/>']);
    }

    protected function fakeContentUpload(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }
}
