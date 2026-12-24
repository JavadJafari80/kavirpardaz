<?php

namespace Packages\Nfc\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class NfcQrService
{
    public function svg(string $text, int $size = 1024): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(max(128, $size), 2),
            new SvgImageBackEnd
        );

        $svg = (new Writer($renderer))->writeString($text);
        $svg = preg_replace('/^\xEF\xBB\xBF/', '', $svg) ?? $svg;
        $svg = preg_replace('/^\s*<\?xml[^>]*\?>\s*/i', '', $svg) ?? $svg;

        return ltrim($svg);
    }
}
