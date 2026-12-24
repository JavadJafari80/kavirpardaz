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

        return (new Writer($renderer))->writeString($text);
    }
}
