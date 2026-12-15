<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR code of a Pix payload, rendered on the server as SVG (no JavaScript).
 */
final class PixQrCode
{
    /**
     * Render the payload as an inline SVG element, without the XML declaration.
     */
    public static function svg(string $payload, int $size = 256): string
    {
        $svg = (new Writer(new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd,
        )))->writeString($payload, ecLevel: ErrorCorrectionLevel::M());

        return trim(substr($svg, (int) strpos($svg, "\n") + 1));
    }
}
