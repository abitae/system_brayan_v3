<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Genera códigos QR con bacon/bacon-qr-code directamente (sin el wrapper de
 * Laravel simplesoftwareio/simple-qrcode, que no pudo instalarse por
 * conflicto de versión con Fortify).
 */
class QrCodeGenerator
{
    public static function svgDataUri(string $content, int $size = 150, int $margin = 1): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, $margin), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString($content);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
