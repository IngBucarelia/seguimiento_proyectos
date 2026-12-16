<?php

declare(strict_types=1);

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Symfony\Component\HttpFoundation\HeaderUtils;

class CorporatePdfService
{
    /**
     * Configuración centralizada de documentos corporativos.
     *
     * @var array<string, mixed>
     */
    protected array $config;

    public function __construct(protected ViewFactory $viewFactory)
    {
        $this->config = (array) config('corporate_pdf', []);
    }

    /**
     * Genera un PDF a partir de una vista Blade y devuelve su contenido binario.
     *
     * El flujo es:
     * 1. Renderiza la plantilla Blade con DomPDF (contenido transparente).
     * 2. Importa cada página del contenido con FPDI.
     * 3. Coloca las imágenes de encabezado y pie configuradas en todas las páginas.
     * 4. Superpone el contenido sobre las imágenes y agrega una numeración discreta.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function toBinary(string $view, array $data = [], array $options = []): string
    {
        $orientation = $this->normalizeOrientation(
            (string) ($options['orientation'] ?? $this->config['orientation'] ?? 'portrait')
        );

        $paperSize = strtolower((string) ($options['paper_size'] ?? $this->config['page_size'] ?? 'letter'));

        $html = $this->viewFactory->make($view, $data)->render();

        $dompdf = Pdf::loadHTML($html);
        $dompdf->setPaper($paperSize, $orientation);
        $dompdf->setOption('defaultFont', 'DejaVu Sans');

        $contentPdf = $dompdf->output();

        return $this->overlayCorporateTemplate($contentPdf, $paperSize, $orientation);
    }

    /**
     * Devuelve el PDF para visualización inline en el navegador.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function stream(string $view, array $data = [], array $options = []): Response
    {
        return $this->respond($view, $data, $options, false);
    }

    /**
     * Devuelve el PDF como descarga adjunta.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function download(string $view, array $data = [], array $options = []): Response
    {
        return $this->respond($view, $data, $options, true);
    }

    /**
     * Construye la respuesta HTTP del PDF con el nombre de archivo indicado.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    protected function respond(string $view, array $data, array $options, bool $download): Response
    {
        $binary = $this->toBinary($view, $data, $options);
        $filename = $this->normalizeFilename(
            (string) ($options['filename'] ?? $this->defaultFilename($view))
        );

        $fallbackFilename = preg_replace('/[^A-Za-z0-9._-]+/', '_', Str::ascii($filename)) ?: 'documento.pdf';

        $disposition = HeaderUtils::makeDisposition(
            $download ? 'attachment' : 'inline',
            $filename,
            $fallbackFilename,
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Superpone el contenido generado por DomPDF sobre las imágenes corporativas.
     */
    protected function overlayCorporateTemplate(string $contentPdf, string $paperSize, string $orientation): string
    {
        $headerPath = (string) ($this->config['header_image_path'] ?? public_path('archives/header.jpg'));
        $footerPath = (string) ($this->config['footer_image_path'] ?? public_path('archives/footer.jpg'));

        if (! is_file($headerPath) || ! is_readable($headerPath)) {
            throw new RuntimeException('No se encontró la imagen de encabezado corporativo: '.$headerPath);
        }

        if (! is_file($footerPath) || ! is_readable($footerPath)) {
            throw new RuntimeException('No se encontró la imagen de pie corporativo: '.$footerPath);
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'corporate-pdf-');

        if ($temporaryFile === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para generar el PDF.');
        }

        try {
            if (file_put_contents($temporaryFile, $contentPdf) === false) {
                throw new RuntimeException('No se pudo escribir el PDF temporal de contenido.');
            }

            $orientationCode = $orientation === 'landscape' ? 'L' : 'P';
            $fpdi = new Fpdi($orientationCode, 'pt', $paperSize);
            $fpdi->SetAutoPageBreak(false);

            $contentPageCount = $fpdi->setSourceFile($temporaryFile);

            if ($contentPageCount < 1) {
                throw new RuntimeException('El documento no contiene páginas para generar.');
            }

            $contentPageIds = [];

            for ($pageNumber = 1; $pageNumber <= $contentPageCount; $pageNumber++) {
                $contentPageIds[] = $fpdi->importPage($pageNumber);
            }

            $totalPages = count($contentPageIds);
            $pageWidth = $fpdi->GetPageWidth();
            $pageHeight = $fpdi->GetPageHeight();

            $headerHeight = $this->resolveImageHeightAtWidth($headerPath, $pageWidth);
            $footerHeight = $this->resolveImageHeightAtWidth($footerPath, $pageWidth);

            foreach ($contentPageIds as $index => $contentPageId) {
                $fpdi->AddPage($orientationCode, $paperSize);

                $fpdi->useTemplate($contentPageId, 0, 0, $pageWidth, $pageHeight);
                $fpdi->Image($headerPath, 0, 0, $pageWidth, $headerHeight);
                $fpdi->Image($footerPath, 0, $pageHeight - $footerHeight, $pageWidth, $footerHeight);

                $this->drawPageNumber($fpdi, $index + 1, $totalPages, $pageWidth, $pageHeight, $footerHeight);
            }

            return $fpdi->Output('S');
        } finally {
            if (is_file($temporaryFile)) {
                @unlink($temporaryFile);
            }
        }
    }

    /**
     * Calcula la altura proporcional de una imagen al ancho indicado.
     */
    protected function resolveImageHeightAtWidth(string $path, float $width): float
    {
        $size = @getimagesize($path);

        if ($size === false || ($size[0] ?? 0) <= 0 || ($size[1] ?? 0) <= 0) {
            throw new RuntimeException('No se pudieron leer las dimensiones de la imagen corporativa: '.$path);
        }

        return $width * ((float) $size[1] / (float) $size[0]);
    }

    /**
     * Dibuja la numeración discreta en la franja libre entre el contenido y el pie.
     */
    protected function drawPageNumber(
        Fpdi $fpdi,
        int $currentPage,
        int $totalPages,
        float $pageWidth,
        float $pageHeight,
        float $footerHeight,
    ): void {
        $label = sprintf('Página %d de %d', $currentPage, $totalPages);

        if (function_exists('mb_convert_encoding')) {
            $label = mb_convert_encoding($label, 'Windows-1252', 'UTF-8');
        }

        $fpdi->SetFont('helvetica', '', 7.5);
        $fpdi->SetTextColor(100, 116, 139);
        $fpdi->SetXY(0, $pageHeight - $footerHeight - 15);
        $fpdi->Cell($pageWidth, 9, $label, 0, 0, 'C');
    }

    protected function normalizeOrientation(string $orientation): string
    {
        return strtolower(trim($orientation)) === 'landscape' ? 'landscape' : 'portrait';
    }

    protected function normalizeFilename(string $filename): string
    {
        $filename = trim(str_replace('\\', '/', $filename));
        $filename = basename($filename);

        if ($filename === '') {
            $filename = 'documento.pdf';
        }

        $filename = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/', '-', $filename) ?? 'documento.pdf';
        $filename = trim($filename, " .\t\n\r\0\x0B");

        if ($filename === '') {
            $filename = 'documento.pdf';
        }

        if (! str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return $filename;
    }

    protected function defaultFilename(string $view): string
    {
        $slug = Str::slug(basename($view));

        return ($slug !== '' ? $slug : 'documento').'-'.now()->format('Ymd').'.pdf';
    }
}
