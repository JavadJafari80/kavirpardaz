<?php

namespace App\Services\SoftwareDocuments;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class SoftwareDocumentPdfService
{
    public function htmlToPdf(string $html, string $filename = 'document.pdf'): \Symfony\Component\HttpFoundation\Response
    {
        $content = $this->htmlToBinary($html);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => strlen($content),
        ]);
    }

    public function htmlToInlinePdf(string $html, string $filename = 'document.pdf'): \Symfony\Component\HttpFoundation\Response
    {
        $content = $this->htmlToBinary($html);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Content-Length' => strlen($content),
        ]);
    }

    public function htmlToBinary(string $html): string
    {
        $mpdf = $this->makeMpdf();
        $this->writeHtmlSafely($mpdf, $html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * mPDF روی رشته‌های خیلی بزرگ (مثلاً با base64) از pcre.backtrack_limit رد می‌شود.
     */
    protected function writeHtmlSafely(Mpdf $mpdf, string $html): void
    {
        $limit = (int) ini_get('pcre.backtrack_limit');
        if ($limit < 10000000) {
            ini_set('pcre.backtrack_limit', '10000000');
        }

        if (strlen($html) < 600000) {
            $mpdf->WriteHTML($html);

            return;
        }

        // جدا کردن head/style از body و نوشتن تکه‌تکه
        if (preg_match('/<body\b[^>]*>(.*)<\/body>/is', $html, $bodyMatch)) {
            $head = preg_replace('/<body\b[^>]*>.*<\/body>/is', '', $html) ?? $html;
            $mpdf->WriteHTML($head);

            $chunks = $this->chunkHtmlPreserveTags($bodyMatch[1], 400000);
            foreach ($chunks as $chunk) {
                $mpdf->WriteHTML($chunk);
            }

            return;
        }

        foreach ($this->chunkHtmlPreserveTags($html, 400000) as $chunk) {
            $mpdf->WriteHTML($chunk);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function chunkHtmlPreserveTags(string $html, int $maxLen): array
    {
        if (strlen($html) <= $maxLen) {
            return [$html];
        }

        $chunks = [];
        $offset = 0;
        $length = strlen($html);

        while ($offset < $length) {
            if ($length - $offset <= $maxLen) {
                $chunks[] = substr($html, $offset);
                break;
            }

            $cut = $offset + $maxLen;
            $boundary = strrpos(substr($html, $offset, $maxLen), '>');
            if ($boundary === false || $boundary < (int) ($maxLen * 0.5)) {
                $boundary = $maxLen;
            } else {
                $boundary += 1;
            }

            $chunks[] = substr($html, $offset, $boundary);
            $offset += $boundary;
        }

        return $chunks;
    }

    protected function makeMpdf(): Mpdf
    {
        $this->ensureFonts();

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];
        $fontDirs[] = storage_path('fonts');
        $fontDirs[] = public_path('fonts/sgkara');

        $defaultFontConfig = (new FontVariables)->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $sgRegular = public_path('fonts/sgkara/SGKara-Regular.ttf');
        $sgBold = public_path('fonts/sgkara/SGKara-Bold.ttf');
        if (! $this->isUsableTrueTypeFont($sgRegular) || ! $this->isUsableTrueTypeFont($sgBold)) {
            throw new \RuntimeException('فونت SG Kara برای ساخت PDF رسید پیدا نشد.');
        }

        $fontData['sgkara'] = [
            'R' => 'SGKara-Regular.ttf',
            'B' => 'SGKara-Bold.ttf',
            'useOTL' => 0xFF,
            'useKashida' => 75,
        ];

        $vazirRegular = storage_path('fonts/Vazirmatn-Regular.ttf');
        $vazirBold = storage_path('fonts/Vazirmatn-Bold.ttf');
        if ($this->isUsableTrueTypeFont($vazirRegular) && $this->isUsableTrueTypeFont($vazirBold)) {
            $fontData['vazirmatn'] = [
                'R' => 'Vazirmatn-Regular.ttf',
                'B' => 'Vazirmatn-Bold.ttf',
                'useOTL' => 0xFF,
                'useKashida' => 75,
            ];
        }

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 8,
            'margin_bottom' => 8,
            'tempDir' => storage_path('app/mpdf-temp'),
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => 'sgkara',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'directionality' => 'rtl',
        ]);
    }

    protected function ensureFonts(): void
    {
        $dir = storage_path('fonts');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $temp = storage_path('app/mpdf-temp');
        if (! is_dir($temp)) {
            mkdir($temp, 0755, true);
        }

        $regular = $dir.DIRECTORY_SEPARATOR.'Vazirmatn-Regular.ttf';
        $bold = $dir.DIRECTORY_SEPARATOR.'Vazirmatn-Bold.ttf';

        $this->installFontIfNeeded($regular, public_path('fonts/Iransans/ttf/IRANSansWeb(FaNum).ttf'));
        $this->installFontIfNeeded(
            $bold,
            public_path('fonts/Iransans/ttf/IRANSansWeb(FaNum)_Bold.ttf'),
            $regular
        );
    }

    protected function installFontIfNeeded(string $destination, string $source, ?string $fallbackSource = null): void
    {
        if ($this->isUsableTrueTypeFont($destination)) {
            return;
        }

        if (is_file($destination)) {
            @unlink($destination);
        }

        $from = $this->isUsableTrueTypeFont($source) ? $source : null;
        if ($from === null && $fallbackSource && $this->isUsableTrueTypeFont($fallbackSource)) {
            $from = $fallbackSource;
        }

        if ($from !== null) {
            copy($from, $destination);
        }
    }

    protected function isUsableTrueTypeFont(string $path): bool
    {
        if (! is_file($path) || filesize($path) < 12) {
            return false;
        }

        $header = (string) file_get_contents($path, false, null, 0, 4);

        return $header === "\x00\x01\x00\x00" || $header === 'true';
    }
}
