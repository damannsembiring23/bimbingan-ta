<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor tabel sederhana ke .xlsx memakai OpenSpout (hemat memori untuk data besar).
 */
class ExcelExport
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headings, iterable $rows, ?string $title = null): BinaryFileResponse
    {
        $path = TempDir::path().DIRECTORY_SEPARATOR.'export_'.bin2hex(random_bytes(8)).'.xlsx';

        // OpenSpout juga membuat file kerja sementara; arahkan ke storage.
        $options = new \OpenSpout\Writer\XLSX\Options;
        $options->setTempFolder(TempDir::path());

        $writer = new Writer($options);
        $writer->openToFile($path);

        if ($title) {
            $writer->addRow(Row::fromValues([$title]));
            $writer->addRow(Row::fromValues(['Dicetak: '.now()->format('d/m/Y H:i')]));
            $writer->addRow(Row::fromValues([]));
        }

        $writer->addRow(Row::fromValues($headings));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_map(
                fn ($value) => is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (is_null($value) ? '' : $value),
                array_values($row),
            )));
        }

        $writer->close();

        return response()->download($path, $filename)->deleteFileAfterSend();
    }
}
