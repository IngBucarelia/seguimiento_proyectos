<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;

class DocumentContextExtractorService
{
    /**
     * @return array<int, string>
     */
    public function allowedExtensions(): array
    {
        $extensions = config('ai.uploads.allowed_extensions', ['pdf', 'md', 'txt', 'json']);

        return is_array($extensions) ? array_values(array_map('strval', $extensions)) : ['pdf', 'md', 'txt', 'json'];
    }

    public function maxFiles(): int
    {
        return max(1, (int) config('ai.uploads.max_files', 5));
    }

    public function maxFileKilobytes(): int
    {
        return max(1, (int) config('ai.uploads.max_file_kb', 10240));
    }

    public function maxCharsPerFile(): int
    {
        return max(1000, (int) config('ai.uploads.max_chars_per_file', 180000));
    }

    public function maxCharsTotal(): int
    {
        return max(1000, (int) config('ai.uploads.max_chars_total', 240000));
    }

    /**
     * Validates extension, MIME type and size of an uploaded context file.
     *
     * @throws ValidationException
     */
    public function validateFile(UploadedFile $file, string $errorKey = 'contextFiles'): void
    {
        $name = $this->displayName($file);
        $extension = $this->extensionOf($file);

        if (! in_array($extension, $this->allowedExtensions(), true)) {
            throw ValidationException::withMessages([
                $errorKey => 'El archivo «'.$name.'» no es válido. Solo se permiten archivos '.strtoupper(implode(', ', $this->allowedExtensions())).'.',
            ]);
        }

        $size = $file->getSize();

        if ($size === false || $size <= 0) {
            throw ValidationException::withMessages([
                $errorKey => 'El archivo «'.$name.'» está vacío o no se pudo leer.',
            ]);
        }

        if ($size > ($this->maxFileKilobytes() * 1024)) {
            throw ValidationException::withMessages([
                $errorKey => 'El archivo «'.$name.'» supera el tamaño máximo permitido de '.$this->maxFileKilobytes().' KB.',
            ]);
        }

        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            throw ValidationException::withMessages([
                $errorKey => 'No se pudo acceder al archivo «'.$name.'». Inténtalo de nuevo.',
            ]);
        }

        $mime = $this->detectMime($path);

        if (! $this->isAllowedMime($extension, $mime)) {
            throw ValidationException::withMessages([
                $errorKey => 'El contenido del archivo «'.$name.'» no corresponde a un formato '.strtoupper($extension).' válido.',
            ]);
        }

        if ($extension === 'pdf') {
            $handle = @fopen($path, 'rb');
            $header = $handle !== false ? (string) fread($handle, 5) : '';

            if ($handle !== false) {
                fclose($handle);
            }

            if ($header !== '%PDF-') {
                throw ValidationException::withMessages([
                    $errorKey => 'El archivo «'.$name.'» no es un PDF válido.',
                ]);
            }
        }
    }

    /**
     * Extracts plain text from a validated upload.
     *
     * @return array{name: string, extension: string, size: int, text: string, truncated: bool}
     *
     * @throws ValidationException
     */
    public function extract(UploadedFile $file, string $errorKey = 'contextFiles'): array
    {
        $this->validateFile($file, $errorKey);

        $name = $this->displayName($file);
        $extension = $this->extensionOf($file);
        $path = $file->getRealPath();

        if ($path === false) {
            throw ValidationException::withMessages([
                $errorKey => 'No se pudo leer el archivo «'.$name.'».',
            ]);
        }

        try {
            $text = match ($extension) {
                'pdf' => $this->extractPdfText($path),
                'md', 'txt', 'json' => $this->readTextFile($path),
                default => '',
            };
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $errorKey => 'No se pudo leer el archivo «'.$name.'». Verifica que no esté dañado o protegido.',
            ]);
        }

        $text = $this->normalizeText($text);

        if ($text === '') {
            throw ValidationException::withMessages([
                $errorKey => 'No se pudo extraer texto legible del archivo «'.$name.'». Si es un PDF escaneado, adjunta una versión con texto seleccionable.',
            ]);
        }

        $truncated = false;
        $limit = $this->maxCharsPerFile();

        if (mb_strlen($text) > $limit) {
            $text = rtrim(mb_substr($text, 0, $limit));
            $truncated = true;
        }

        return [
            'name' => $name,
            'extension' => $extension,
            'size' => (int) $file->getSize(),
            'text' => $text,
            'truncated' => $truncated,
        ];
    }

    /**
     * Extracts and combines multiple context files into a single prompt block.
     *
     * @param  array<int|string, mixed>  $files
     * @return array{items: array<int, array{name: string, extension: string, size: int, text: string, truncated: bool}>, combined: string, truncated: bool}
     *
     * @throws ValidationException
     */
    public function extractMany(array $files, string $errorKey = 'contextFiles'): array
    {
        $uploads = array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile));

        if ($uploads === []) {
            return ['items' => [], 'combined' => '', 'truncated' => false];
        }

        if (count($uploads) > $this->maxFiles()) {
            throw ValidationException::withMessages([
                $errorKey => 'Puedes adjuntar como máximo '.$this->maxFiles().' archivos de contexto.',
            ]);
        }

        foreach ($uploads as $upload) {
            $this->validateFile($upload, $errorKey);
        }

        $budget = $this->maxCharsTotal();
        $used = 0;
        $items = [];
        $blocks = [];
        $anyTruncated = false;

        foreach ($uploads as $upload) {
            $item = $this->extract($upload, $errorKey);
            $remaining = $budget - $used;

            if ($remaining <= 0) {
                $anyTruncated = true;

                continue;
            }

            if (mb_strlen($item['text']) > $remaining) {
                $item['text'] = rtrim(mb_substr($item['text'], 0, $remaining));
                $item['truncated'] = true;
                $anyTruncated = true;
            }

            $used += mb_strlen($item['text']);
            $items[] = $item;
            $blocks[] = '--- Archivo: '.$item['name'].' ('.strtoupper($item['extension']).') ---'."\n".$item['text'];
        }

        return [
            'items' => $items,
            'combined' => implode("\n\n", $blocks),
            'truncated' => $anyTruncated,
        ];
    }

    /**
     * Deletes a temporary uploaded file if the upload object supports it.
     */
    public function deleteTemporaryFile(mixed $file): void
    {
        if (! is_object($file) || ! method_exists($file, 'delete')) {
            return;
        }

        try {
            $file->delete();
        } catch (Throwable) {
            // La limpieza temporal de Livewire se encarga si falla el borrado inmediato.
        }
    }

    public function displayName(UploadedFile $file): string
    {
        $name = trim((string) $file->getClientOriginalName());

        return $name !== '' ? $name : 'archivo';
    }

    private function extensionOf(UploadedFile $file): string
    {
        $extension = strtolower(trim((string) $file->getClientOriginalExtension()));

        if ($extension === '') {
            $extension = strtolower((string) pathinfo($this->displayName($file), PATHINFO_EXTENSION));
        }

        return $extension;
    }

    private function detectMime(string $path): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);

            if (is_string($mime) && $mime !== '') {
                return strtolower($mime);
            }
        }

        return strtolower((string) mime_content_type($path));
    }

    private function isAllowedMime(string $extension, string $mime): bool
    {
        $allowed = match ($extension) {
            'pdf' => ['application/pdf', 'application/x-pdf'],
            'md' => ['text/plain', 'text/markdown', 'text/x-markdown'],
            'txt' => ['text/plain'],
            'json' => ['application/json', 'text/plain', 'text/json', 'application/x-json'],
            default => [],
        };

        return in_array($mime, $allowed, true);
    }

    private function extractPdfText(string $path): string
    {
        $config = new Config;
        $config->setDecodeMemoryLimit((int) config('ai.uploads.pdf_decode_memory_limit', 64 * 1024 * 1024));
        $config->setRetainImageContent(false);

        $parser = new Parser([], $config);
        $document = $parser->parseFile($path);

        return (string) $document->getText();
    }

    private function readTextFile(string $path): string
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException('No se pudo leer el archivo de texto.');
        }

        return $contents;
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        if ($text !== '' && ! mb_check_encoding($text, 'UTF-8')) {
            $encoding = mb_detect_encoding($text, ['UTF-8', 'Windows-1252', 'ISO-8859-1'], true) ?: 'UTF-8';
            $text = mb_convert_encoding($text, 'UTF-8', $encoding);
        }

        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
        $text = preg_replace("/[ \t]+$/m", '', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
