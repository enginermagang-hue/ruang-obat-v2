<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Throwable;

/**
 * QR sederhana untuk kop dokumen cetak (data URI SVG).
 */
final class QrCode
{
    public static function svgDataUri(string $payload, int $size = 96): ?string
    {
        try {
            $writer = new Writer(new ImageRenderer(new RendererStyle($size), new SvgImageBackEnd));
            $svg = $writer->writeString($payload);
        } catch (Throwable) {
            return null;
        }

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
