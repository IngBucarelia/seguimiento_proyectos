<?php

declare(strict_types=1);

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvExporter
{
    private const DELIMITER = ';';

    /**
     * Build a UTF-8 BOM CSV download protected against spreadsheet formula injection.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     * @param  list<array<int, mixed>>  $summaryRows
     */
    public static function download(string $filename, array $headers, iterable $rows, array $summaryRows = []): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($headers, $rows, $summaryRows): void {
                $handle = fopen('php://output', 'w');

                if ($handle === false) {
                    return;
                }

                fwrite($handle, "\xEF\xBB\xBF");

                self::writeRow($handle, $headers);

                foreach ($rows as $row) {
                    self::writeRow($handle, $row);
                }

                if ($summaryRows !== []) {
                    self::writeRow($handle, []);

                    foreach ($summaryRows as $summaryRow) {
                        self::writeRow($handle, $summaryRow);
                    }
                }

                fclose($handle);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ],
        );
    }

    /**
     * @param  resource  $handle
     * @param  array<int, mixed>  $row
     */
    private static function writeRow($handle, array $row): void
    {
        $safeRow = array_map(
            static fn (mixed $value): string|int|float => self::sanitizeCell($value),
            $row,
        );

        fputcsv($handle, $safeRow, self::DELIMITER, '"', '');
    }

    private static function sanitizeCell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $value = str_replace("\0", '', (string) ($value ?? ''));

        if ($value === '') {
            return '';
        }

        $trimmed = ltrim($value, " \t\r\n");

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        if (str_starts_with($value, "\t") || str_starts_with($value, "\r")) {
            return "'".$value;
        }

        return $value;
    }
}
