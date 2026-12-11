<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** Membuat gambar QR (SVG) dari teks, tanpa layanan luar. Dipakai untuk QRIS di layar kasir. */
class QrCode
{
    public static function svg(string $text, int $size = 260): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd)))->writeString($text);

        return trim(substr($svg, strpos($svg, "\n") + 1)); // buang baris deklarasi XML di awal
    }
}
