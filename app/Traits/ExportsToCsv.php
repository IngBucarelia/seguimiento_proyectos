<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait ExportsToCsv
{
    /**
     * Exporta datos a CSV con codificación UTF-8 BOM y protección contra inyección de fórmulas.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @param  array<int, string>  $headers
     */
    protected function exportToCsv(array $data, array $headers, string $filename): StreamedResponse
    {
        $filename = Str::slug($filename).'.csv';

        return response()->stream(
            function () use ($data, $headers): void {
                $output = fopen('php://output', 'w');

                if ($output === false) {
                    return;
                }

                // UTF-8 BOM para que Excel y Google Sheets abran correctamente tildes y ñ
                fwrite($output, "\xEF\xBB\xBF");

                // Escribir cabeceras
                fputcsv($output, $headers);

                // Escribir filas
                foreach ($data as $row) {
                    $sanitizedRow = array_map([$this, 'sanitizeCsvCell'], $row);
                    fputcsv($output, $sanitizedRow);
                }

                fclose($output);
            },
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]
        );
    }

    /**
     * Sanitiza una celda CSV para prevenir inyección de fórmulas.
     */
    private function sanitizeCsvCell(mixed $value): string
    {
        $strValue = (string) $value;

        // Si comienza con caracteres peligrosos, agregar comilla simple
        if (preg_match('/^[=+\-@\t\r]/', $strValue) === 1) {
            return "'".$strValue;
        }

        return $strValue;
    }
}
