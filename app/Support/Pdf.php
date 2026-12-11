<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

/**
 * Pembungkus tipis dompdf: render view Blade menjadi PDF.
 * Sengaja tidak memakai paket khusus Laravel agar tidak terikat versi framework.
 */
class Pdf
{
    /**
     * @param  array<string, mixed>  $data
     * @param  string|array<int, float>  $paper  'A4', 'A5', atau [0, 0, lebar_pt, tinggi_pt]
     */
    public static function render(string $view, array $data = [], string|array $paper = 'A4', string $orientation = 'portrait'): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        // Folder kerja dompdf di dalam storage, bukan folder TEMP sistem (lihat TempDir).
        $options->set('tempDir', TempDir::path());
        $options->set('fontDir', TempDir::path('fonts'));
        $options->set('fontCache', TempDir::path('fonts'));

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data)->render());
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  string|array<int, float>  $paper
     */
    public static function stream(string $view, array $data, string $filename, string|array $paper = 'A4', string $orientation = 'portrait'): Response
    {
        return response(self::render($view, $data, $paper, $orientation), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /** Ukuran kertas khusus dalam milimeter → poin PDF. */
    public static function mm(float $width, float $height): array
    {
        $pt = 72 / 25.4;

        return [0, 0, round($width * $pt, 2), round($height * $pt, 2)];
    }
}
