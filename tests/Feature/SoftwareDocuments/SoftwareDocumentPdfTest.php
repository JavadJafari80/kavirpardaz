<?php

namespace Tests\Feature\SoftwareDocuments;

use App\Services\SoftwareDocuments\SoftwareDocumentPdfService;
use Tests\TestCase;

class SoftwareDocumentPdfTest extends TestCase
{
    public function test_pdf_renders_when_cached_vazirmatn_files_are_empty(): void
    {
        $dir = storage_path('fonts');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $regular = $dir.DIRECTORY_SEPARATOR.'Vazirmatn-Regular.ttf';
        $bold = $dir.DIRECTORY_SEPARATOR.'Vazirmatn-Bold.ttf';
        $regularBackup = is_file($regular) ? file_get_contents($regular) : null;
        $boldBackup = is_file($bold) ? file_get_contents($bold) : null;

        file_put_contents($regular, '');
        file_put_contents($bold, '');

        try {
            $pdf = app(SoftwareDocumentPdfService::class)->htmlToBinary(
                '<html><body><p>پیش‌فاکتور فروش</p></body></html>'
            );
        } finally {
            if ($regularBackup === null) {
                @unlink($regular);
            } else {
                file_put_contents($regular, $regularBackup);
            }

            if ($boldBackup === null) {
                @unlink($bold);
            } else {
                file_put_contents($bold, $boldBackup);
            }
        }

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(500, strlen($pdf));
    }
}
