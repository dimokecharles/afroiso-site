<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

class QrCode
{
    /** A QR code for the given text, as an SVG picture. */
    public static function svg(string $text): string
    {
        return (new Generator(new QROptions(['outputBase64' => false, 'eccLevel' => EccLevel::M])))->render($text);
    }
}
