<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UserSignatureService
{
    private const DISK = 'local';

    private const DIRECTORY = 'user-signatures';

    public function store(UploadedFile $signature): string
    {
        $path = $signature->store(self::DIRECTORY, self::DISK);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('No se pudo almacenar la firma del usuario.');
        }

        return $path;
    }

    public function delete(?string $signaturePath): void
    {
        $path = $this->normalizePath($signaturePath);

        if ($path === null) {
            return;
        }

        $disk = $this->disk();

        if (! $disk->exists($path)) {
            return;
        }

        if (! $disk->delete($path)) {
            throw new RuntimeException('No se pudo eliminar la firma anterior del usuario.');
        }
    }

    public function temporaryUrl(?string $signaturePath): ?string
    {
        $path = $this->normalizePath($signaturePath);

        if ($path === null) {
            return null;
        }

        $disk = $this->disk();
        $this->ensureExists($disk, $path);

        return $disk->temporaryUrl($path, now()->addMinutes(5));
    }

    public function dataUri(?string $signaturePath): ?string
    {
        $path = $this->normalizePath($signaturePath);

        if ($path === null) {
            return null;
        }

        $disk = $this->disk();
        $this->ensureExists($disk, $path);

        $mimeType = $disk->mimeType($path);

        if (! in_array($mimeType, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            throw new RuntimeException('La firma del usuario no tiene un formato de imagen permitido.');
        }

        $contents = $disk->get($path);

        if (! is_string($contents) || $contents === '') {
            throw new RuntimeException('No se pudo leer la firma configurada para el usuario.');
        }

        return sprintf('data:%s;base64,%s', $mimeType, base64_encode($contents));
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk(self::DISK);
    }

    private function normalizePath(?string $signaturePath): ?string
    {
        $path = trim((string) $signaturePath);

        if ($path === '') {
            return null;
        }

        if (! str_starts_with($path, self::DIRECTORY.'/')) {
            throw new RuntimeException('La ruta configurada para la firma del usuario no es válida.');
        }

        return $path;
    }

    private function ensureExists(FilesystemAdapter $disk, string $path): void
    {
        if (! $disk->exists($path)) {
            throw new RuntimeException('La firma configurada para el usuario no está disponible.');
        }
    }
}
