<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class DeployService
{
    private const DEFAULT_TIMEOUT = 180;

    private const INSTALL_TIMEOUT = 300;

    private string $basePath;

    private string $remote;

    private string $branch;

    public function __construct()
    {
        $this->basePath = base_path();
        $this->remote = trim((string) config('services.deploy.remote', 'origin'));
        $this->branch = trim((string) config('services.deploy.branch', 'main'));
    }

    /**
     * Execute the deployment pipeline and always return the public response contract.
     *
     * @return array<string, mixed>
     */
    public function deploy(bool $forceMigrate = false): array
    {
        $result = $this->emptyResult();
        $lockPath = storage_path('framework/deploy.lock');
        $lock = @fopen($lockPath, 'c');

        if ($lock === false) {
            return $this->failedResult(
                $result,
                500,
                'No se pudo crear el bloqueo exclusivo de despliegue.',
                'bloqueo de despliegue',
                'No fue posible abrir storage/framework/deploy.lock.',
            );
        }

        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                $result['ok'] = false;
                $result['status_code'] = 423;
                $result['message'] = 'Otro despliegue está en curso. Inténtalo nuevamente cuando termine.';
                $this->appendStep($result, 'bloqueo de despliegue', 'warning', 'No se adquirió el bloqueo exclusivo.');

                return $result;
            }

            $this->appendStep($result, 'bloqueo de despliegue', 'ok', 'Bloqueo exclusivo adquirido.');
            $this->runPipeline($result, $forceMigrate);

            $result['ok'] = true;
            $result['status_code'] = 200;
            $result['message'] = $result['before_commit'] === $result['after_commit']
                ? 'El servidor ya estaba actualizado. Cachés limpiadas y verificaciones completadas.'
                : 'Actualización completada correctamente.';

            Log::info('Deploy ejecutado correctamente', [
                'remote' => $result['remote'],
                'branch' => $result['branch'],
                'before_commit' => $result['before_commit'],
                'after_commit' => $result['after_commit'],
                'changed_files' => $result['changed_files'],
            ]);
        } catch (Throwable $exception) {
            $result['ok'] = false;
            $result['status_code'] = 500;
            $result['message'] = 'No se pudo completar el despliegue. Revisa los pasos fallidos.';

            if (! $this->hasErrorStep($result)) {
                $this->appendStep(
                    $result,
                    'despliegue',
                    'error',
                    $exception->getMessage(),
                );
            }

            Log::error('Error en deploy', [
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
                'remote' => $result['remote'],
                'branch' => $result['branch'],
                'before_commit' => $result['before_commit'],
                'after_commit' => $result['after_commit'],
                'changed_files' => $result['changed_files'],
            ]);
        } finally {
            if (is_resource($lock)) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function runPipeline(array &$result, bool $forceMigrate): void
    {
        $this->validateGitConfiguration();

        $git = $this->resolveGit();
        $php = $this->resolvePhp();
        $composer = $this->resolveExecutable(
            'composer',
            config('services.deploy.composer_bin'),
        );
        $npm = $this->resolveExecutable(
            'npm',
            config('services.deploy.npm_bin'),
        );

        if ($git === null) {
            throw new RuntimeException('No se encontró el ejecutable de Git.');
        }

        if ($php === null) {
            throw new RuntimeException('No se encontró un ejecutable CLI de PHP.');
        }

        $this->appendStep(
            $result,
            'resolución de binarios',
            'info',
            implode("\n", array_filter([
                'Git: '.$git,
                'PHP: '.$php,
                $composer !== null ? 'Composer: '.$composer : 'Composer: no disponible',
                $npm !== null ? 'npm: '.$npm : 'npm: no disponible',
            ])),
        );

        $result['before_commit'] = $this->runCritical(
            $result,
            'commit inicial',
            $this->gitCommand($git, ['rev-parse', '--short', 'HEAD']),
        );
        $result['after_commit'] = null;

        $this->runCritical(
            $result,
            'git fetch',
            $this->gitCommand($git, ['fetch', $this->remote, $this->branch]),
        );

        $this->runCritical(
            $result,
            'git pull',
            $this->gitCommand($git, ['pull', '--ff-only', $this->remote, $this->branch]),
        );

        $result['after_commit'] = $this->runCritical(
            $result,
            'commit final',
            $this->gitCommand($git, ['rev-parse', '--short', 'HEAD']),
        );

        if ($result['before_commit'] !== $result['after_commit']) {
            $diffOutput = $this->runCritical(
                $result,
                'archivos modificados',
                $this->gitCommand($git, [
                    'diff',
                    '--name-only',
                    (string) $result['before_commit'],
                    (string) $result['after_commit'],
                ]),
            );
            $result['changed_files'] = $this->outputLines($diffOutput);
        } else {
            $result['changed_files'] = [];
            $this->appendStep(
                $result,
                'archivos modificados',
                'skipped',
                'El commit no cambió; no hay archivos modificados.',
            );
        }

        $this->syncComposer($result, $composer, $php);
        $this->syncFrontend($result, $npm);
        $this->syncMigrations($result, $php, $forceMigrate);
        $this->syncStorageLink($result, $php);
        $this->clearCaches($result, $php);
        $this->restartQueues($result, $php);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function syncComposer(array &$result, ?string $composer, string $php): void
    {
        $changedFiles = (array) $result['changed_files'];
        $needsInstall = ! is_dir($this->basePath.'/vendor')
            || in_array('composer.json', $changedFiles, true)
            || in_array('composer.lock', $changedFiles, true);

        if (! $needsInstall) {
            $this->appendStep(
                $result,
                'dependencias PHP',
                'skipped',
                'No cambiaron composer.json ni composer.lock y vendor existe.',
            );

            return;
        }

        if ($composer === null) {
            $this->appendStep(
                $result,
                'dependencias PHP',
                'warning',
                'Composer no está disponible. Verifica que vendor esté sincronizado y sea ejecutable.',
            );

            return;
        }

        $this->runCritical(
            $result,
            'dependencias PHP',
            $this->composerCommand($composer, $php, [
                'install',
                '--no-interaction',
                '--prefer-dist',
                '--optimize-autoloader',
            ]),
            self::INSTALL_TIMEOUT,
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function syncFrontend(array &$result, ?string $npm): void
    {
        $changedFiles = (array) $result['changed_files'];
        $manifestExists = is_file($this->basePath.'/public/build/manifest.json');
        $needsBuild = ! $manifestExists || $this->hasFrontendChanges($changedFiles);

        if (! $needsBuild) {
            $this->appendStep(
                $result,
                'assets frontend',
                'skipped',
                'No hubo cambios frontend y existe public/build/manifest.json.',
            );

            return;
        }

        if ($npm === null) {
            $this->appendStep(
                $result,
                'assets frontend',
                'info',
                'npm no está disponible. Asegura que public/build esté generado y versionado o disponible en el servidor.',
            );

            return;
        }

        $installCommand = is_file($this->basePath.'/package-lock.json')
            ? ['ci']
            : ['install'];
        if (! $this->runNonCritical(
            $result,
            'dependencias frontend',
            [$npm, ...$installCommand],
            self::INSTALL_TIMEOUT,
        )) {
            return;
        }

        $this->runNonCritical(
            $result,
            'compilación frontend',
            [$npm, 'run', 'build'],
            self::INSTALL_TIMEOUT,
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function syncMigrations(array &$result, string $php, bool $forceMigrate): void
    {
        $mode = $forceMigrate ? 'forzada por la petición' : 'automática';
        $output = $this->runCritical(
            $result,
            'migraciones',
            [$php, 'artisan', 'migrate', '--force', '--no-interaction'],
            self::INSTALL_TIMEOUT,
        );

        $this->replaceLastStepOutput($result, 'Modo '.$mode.".\n".$output);

        $this->runNonCritical(
            $result,
            'estado de migraciones',
            [$php, 'artisan', 'migrate:status', '--no-interaction'],
            self::DEFAULT_TIMEOUT,
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function syncStorageLink(array &$result, string $php): void
    {
        $storageLink = $this->basePath.'/public/storage';

        if (file_exists($storageLink) || is_link($storageLink)) {
            $this->appendStep(
                $result,
                'enlace de almacenamiento',
                'skipped',
                'public/storage ya existe.',
            );

            return;
        }

        $this->runNonCritical(
            $result,
            'enlace de almacenamiento',
            [$php, 'artisan', 'storage:link', '--no-interaction'],
            self::DEFAULT_TIMEOUT,
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function clearCaches(array &$result, string $php): void
    {
        $this->runCritical(
            $result,
            'limpieza de cachés',
            [$php, 'artisan', 'optimize:clear', '--no-interaction'],
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function restartQueues(array &$result, string $php): void
    {
        $this->runNonCritical(
            $result,
            'reinicio de colas',
            [$php, 'artisan', 'queue:restart', '--no-interaction'],
            self::DEFAULT_TIMEOUT,
        );
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  list<string>  $command
     */
    private function runCritical(
        array &$result,
        string $name,
        array $command,
        int $timeout = self::DEFAULT_TIMEOUT,
    ): string {
        try {
            $step = $this->runCommand($command, $timeout);
        } catch (Throwable $exception) {
            $this->appendStep($result, $name, 'error', $exception->getMessage());

            throw $exception;
        }

        $this->appendStep(
            $result,
            $name,
            $step['successful'] ? 'ok' : 'error',
            $step['output'],
        );

        if (! $step['successful']) {
            throw new RuntimeException(
                sprintf('%s finalizó con el código %s.', $name, $step['exit_code']),
            );
        }

        return $step['output'];
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  list<string>  $command
     */
    private function runNonCritical(
        array &$result,
        string $name,
        array $command,
        int $timeout,
    ): bool {
        try {
            $step = $this->runCommand($command, $timeout);
        } catch (Throwable $exception) {
            $this->appendStep($result, $name, 'error', $exception->getMessage());

            return false;
        }

        $this->appendStep(
            $result,
            $name,
            $step['successful'] ? 'ok' : 'error',
            $step['output'],
        );

        return $step['successful'];
    }

    /**
     * @param  list<string>  $command
     * @return array{successful: bool, exit_code: int, output: string}
     */
    private function runCommand(array $command, int $timeout): array
    {
        $process = new Process($command, $this->basePath, null, null, $timeout);
        $process->run();

        $output = trim($process->getOutput());
        $errorOutput = trim($process->getErrorOutput());

        if ($errorOutput !== '') {
            $output .= ($output !== '' ? "\n" : '').$errorOutput;
        }

        return [
            'successful' => $process->isSuccessful(),
            'exit_code' => $process->getExitCode() ?? 1,
            'output' => $output,
        ];
    }

    /**
     * @param  list<string>  $arguments
     * @return list<string>
     */
    private function gitCommand(string $git, array $arguments): array
    {
        return [
            $git,
            '-c',
            'safe.directory='.str_replace('\\', '/', $this->basePath),
            ...$arguments,
        ];
    }

    /**
     * @param  list<string>  $arguments
     * @return list<string>
     */
    private function composerCommand(string $composer, string $php, array $arguments): array
    {
        if (str_ends_with(strtolower($composer), '.phar')) {
            return [$php, $composer, ...$arguments];
        }

        return [$composer, ...$arguments];
    }

    /**
     * @param  list<string>  $changedFiles
     */
    private function hasFrontendChanges(array $changedFiles): bool
    {
        foreach ($changedFiles as $changedFile) {
            if (in_array($changedFile, [
                'package.json',
                'package-lock.json',
                'vite.config.js',
                'tailwind.config.js',
            ], true)) {
                return true;
            }

            if (
                str_starts_with($changedFile, 'resources/css/')
                || str_starts_with($changedFile, 'resources/js/')
                || str_starts_with($changedFile, 'resources/views/')
            ) {
                return true;
            }
        }

        return false;
    }

    private function resolveGit(): ?string
    {
        return $this->resolveExecutable(
            'git',
            config('services.deploy.git_bin'),
        );
    }

    private function resolvePhp(): ?string
    {
        $configured = config('services.deploy.php_bin');

        if (
            is_string($configured)
            && trim($configured) !== ''
            && ! in_array(strtolower(basename($configured)), ['httpd', 'httpd.exe'], true)
        ) {
            $configuredPath = $this->resolveCandidate(trim($configured), 'php');

            if ($configuredPath !== null) {
                return $configuredPath;
            }
        }

        $phpBinary = strtolower(basename(PHP_BINARY));

        if (
            in_array($phpBinary, ['php', 'php.exe'], true)
            && is_file(PHP_BINARY)
        ) {
            return PHP_BINARY;
        }

        return $this->resolveExecutable('php');
    }

    private function resolveExecutable(string $name, mixed $configured = null): ?string
    {
        if (is_string($configured) && trim($configured) !== '') {
            $resolved = $this->resolveCandidate(trim($configured), $name);

            if ($resolved !== null) {
                return $resolved;
            }
        }

        foreach ($this->knownPaths($name) as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return $this->locateInPath($name);
    }

    private function resolveCandidate(string $candidate, string $name): ?string
    {
        if (is_file($candidate)) {
            return $candidate;
        }

        return $this->locateInPath(basename($candidate) !== '' ? $candidate : $name);
    }

    private function locateInPath(string $name): ?string
    {
        $locator = DIRECTORY_SEPARATOR === '\\' ? 'where.exe' : 'which';
        $process = new Process([$locator, $name], $this->basePath, null, null, 10);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        foreach ($this->outputLines($process->getOutput()) as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function knownPaths(string $name): array
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return match ($name) {
                'git' => ['/usr/bin/git', '/usr/local/bin/git'],
                'php' => ['/usr/bin/php', '/usr/local/bin/php'],
                'composer' => ['/usr/local/bin/composer', '/usr/bin/composer'],
                'npm' => ['/usr/bin/npm', '/usr/local/bin/npm'],
                default => [],
            };
        }

        return match ($name) {
            'git' => $this->windowsGitPaths(),
            'php' => [
                'C:\\xampp\\php\\php.exe',
                'C:\\php\\php.exe',
            ],
            'composer' => [
                'C:\\ProgramData\\ComposerSetup\\bin\\composer.bat',
                'C:\\Program Files\\ComposerSetup\\bin\\composer.bat',
            ],
            'npm' => [
                'C:\\Program Files\\nodejs\\npm.cmd',
            ],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    private function windowsGitPaths(): array
    {
        $paths = [];
        $localAppData = getenv('LOCALAPPDATA');
        $userProfile = getenv('USERPROFILE');
        $userName = getenv('USERNAME');

        if (is_string($localAppData) && $localAppData !== '') {
            $paths[] = rtrim($localAppData, '\\/').'\\Programs\\Git\\cmd\\git.exe';
        }

        if (is_string($userProfile) && $userProfile !== '') {
            $paths[] = rtrim($userProfile, '\\/').'\\AppData\\Local\\Programs\\Git\\cmd\\git.exe';
        }

        if (
            is_string($userName)
            && preg_match('/^[A-Za-z0-9._ -]+$/', $userName) === 1
        ) {
            $paths[] = 'C:\\Users\\'.$userName.'\\AppData\\Local\\Programs\\Git\\cmd\\git.exe';
        }

        return array_values(array_unique([
            ...$paths,
            'C:\\Users\\ingdesarrollo\\AppData\\Local\\Programs\\Git\\cmd\\git.exe',
            'C:\\Program Files\\Git\\cmd\\git.exe',
            'C:\\Program Files (x86)\\Git\\cmd\\git.exe',
        ]));
    }

    private function validateGitConfiguration(): void
    {
        if (
            $this->remote === ''
            || str_starts_with($this->remote, '-')
            || preg_match('/^[A-Za-z0-9._\/-]+$/', $this->remote) !== 1
        ) {
            throw new RuntimeException('DEPLOY_REMOTE no contiene un remoto válido.');
        }

        if (
            $this->branch === ''
            || str_starts_with($this->branch, '-')
            || preg_match('/^[A-Za-z0-9._\/-]+$/', $this->branch) !== 1
        ) {
            throw new RuntimeException('DEPLOY_BRANCH no contiene una rama válida.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyResult(): array
    {
        return [
            'ok' => false,
            'status_code' => 500,
            'message' => 'Despliegue no iniciado.',
            'remote' => $this->remote,
            'branch' => $this->branch,
            'before_commit' => null,
            'after_commit' => null,
            'changed_files' => [],
            'steps' => [],
            'executed_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function failedResult(
        array $result,
        int $statusCode,
        string $message,
        string $stepName,
        string $stepOutput,
    ): array {
        $result['status_code'] = $statusCode;
        $result['message'] = $message;
        $this->appendStep($result, $stepName, 'error', $stepOutput);

        Log::error('Error en deploy', [
            'message' => $message,
            'remote' => $result['remote'],
            'branch' => $result['branch'],
        ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function appendStep(
        array &$result,
        string $name,
        string $status,
        string $output,
    ): void {
        $result['steps'][] = [
            'name' => $name,
            'status' => $status,
            'output' => $output !== '' ? $output : 'El comando no produjo salida.',
        ];
        $result['executed_at'] = now()->toDateTimeString();
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function replaceLastStepOutput(array &$result, string $output): void
    {
        $lastIndex = count($result['steps']) - 1;

        if ($lastIndex >= 0) {
            $result['steps'][$lastIndex]['output'] = $output;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function hasErrorStep(array $result): bool
    {
        foreach (array_reverse((array) $result['steps']) as $step) {
            return is_array($step) && ($step['status'] ?? null) === 'error';
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function outputLines(string $output): array
    {
        $lines = preg_split('/\R/', trim($output)) ?: [];

        return array_values(array_filter(
            array_map('trim', $lines),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
