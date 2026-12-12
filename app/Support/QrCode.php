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

    /**
     * The same QR code ready to place straight into a page: no XML header, a solid white background behind it
     * (the picture itself has a transparent margin, which some phone cameras cannot read), and it scales to its box.
     */
    public static function plainSvg(string $text): string
    {
        $svg = preg_replace('/^<\?xml[^>]*\?>\s*/', '', self::svg($text));
        preg_match('/viewBox="0 0 (\d+) (\d+)"/', $svg, $box);
        $rect = '<rect width="'.($box[1] ?? 100).'" height="'.($box[2] ?? 100).'" fill="#ffffff"/>';

        return preg_replace('/(<svg[^>]*>)/', '$1'.$rect, $svg, 1);
    }
}
