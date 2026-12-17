<?php

namespace Tests\Feature;

use App\Services\SubmissionFileInspector;
use Tests\Concerns\CreatesUploads;
use Tests\TestCase;

class SubmissionFileInspectorTest extends TestCase
{
    use CreatesUploads;

    private SubmissionFileInspector $inspector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inspector = new SubmissionFileInspector;
    }

    public function test_content_must_match_extension(): void
    {
        $this->assertTrue($this->inspector->matchesContent($this->pdfUpload(), 'pdf'));
        $this->assertTrue($this->inspector->matchesContent($this->oleUpload('a.doc'), 'doc'));
        $this->assertTrue($this->inspector->matchesContent($this->oleUpload('a.xls'), 'xls'));
        $this->assertTrue($this->inspector->matchesContent($this->oleUpload('a.ppt'), 'ppt'));
        $this->assertTrue($this->inspector->matchesContent($this->zipUpload(), 'zip'));
        $this->assertTrue($this->inspector->matchesContent($this->ooxmlUpload('a.docx', 'word/document.xml'), 'docx'));
        $this->assertTrue($this->inspector->matchesContent($this->ooxmlUpload('a.xlsx', 'xl/workbook.xml'), 'xlsx'));
        $this->assertTrue($this->inspector->matchesContent($this->ooxmlUpload('a.pptx', 'ppt/presentation.xml'), 'pptx'));
    }

    public function test_mismatched_content_is_rejected(): void
    {
        $this->assertFalse($this->inspector->matchesContent($this->fakeContentUpload('a.pdf', 'bukan pdf'), 'pdf'));
        $this->assertFalse($this->inspector->matchesContent($this->pdfUpload('a.doc'), 'doc'));
        $this->assertFalse($this->inspector->matchesContent($this->pdfUpload('a.zip'), 'zip'));
        $this->assertFalse($this->inspector->matchesContent($this->zipUpload('a.docx'), 'docx'));
        $this->assertFalse($this->inspector->matchesContent($this->ooxmlUpload('a.pptx', 'word/document.xml'), 'pptx'));
        $this->assertFalse($this->inspector->matchesContent($this->fakeContentUpload('a.pdf', ''), 'pdf'));
        $this->assertFalse($this->inspector->matchesContent($this->pdfUpload('a.exe'), 'exe'));
        $this->assertFalse($this->inspector->matchesContent($this->fakeContentUpload('a.docx', "PK\x03\x04rusak"), 'docx'));
    }

    public function test_extension_and_mime_helpers(): void
    {
        $this->assertSame('pdf', $this->inspector->extensionOf($this->pdfUpload('TUGAS.PDF')));
        $this->assertSame('application/pdf', $this->inspector->canonicalMime('pdf'));
        $this->assertSame('application/octet-stream', $this->inspector->canonicalMime('php'));
    }

    public function test_display_name_is_sanitised(): void
    {
        $this->assertSame('passwd.pdf', $this->inspector->displayName($this->pdfUpload('../../etc/passwd.pdf')));
        $this->assertSame('win.pdf', $this->inspector->displayName($this->pdfUpload('..\\..\\win.pdf')));
        $this->assertLessThanOrEqual(150, mb_strlen($this->inspector->displayName($this->pdfUpload(str_repeat('a', 300).'.pdf'))));
    }
}
