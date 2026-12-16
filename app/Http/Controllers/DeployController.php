<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DeployService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeployController extends Controller
{
    public function __construct(private readonly DeployService $deployService) {}

    public function handle(Request $request): JsonResponse|Response
    {
        $expectedToken = trim((string) config('services.deploy.token', ''));

        if ($expectedToken === '') {
            return $this->authorizationResponse(
                $request,
                503,
                'El despliegue no está configurado: falta DEPLOY_TOKEN.',
            );
        }

        if (! $this->isAuthorized($request, $expectedToken)) {
            return $this->authorizationResponse(
                $request,
                403,
                'Token de despliegue inválido o ausente.',
            );
        }

        $result = $this->deployService->deploy($request->boolean('migrate'));
        $statusCode = (int) ($result['status_code'] ?? 500);

        if ($this->expectsJson($request)) {
            return response()->json(
                $result,
                $statusCode,
                $this->noStoreHeaders(),
            );
        }

        return response()->view(
            'deploy.result',
            ['result' => $result],
            $statusCode,
            $this->noStoreHeaders(),
        );
    }

    private function isAuthorized(Request $request, string $expectedToken): bool
    {
        $credentials = [
            $request->header('X-Deploy-Token'),
            $request->bearerToken(),
            $request->input('token'),
        ];

        foreach ($credentials as $credential) {
            if (is_string($credential) && hash_equals($expectedToken, $credential)) {
                return true;
            }
        }

        $signature = $request->header('X-Hub-Signature-256');

        if (! is_string($signature) || $signature === '') {
            return false;
        }

        $expectedSignature = 'sha256='.hash_hmac(
            'sha256',
            $request->getContent(),
            $expectedToken,
        );

        return hash_equals($expectedSignature, $signature);
    }

    private function authorizationResponse(
        Request $request,
        int $statusCode,
        string $message,
    ): JsonResponse|Response {
        if ($this->expectsJson($request)) {
            return response()->json([
                'ok' => false,
                'status_code' => $statusCode,
                'message' => $message,
                'remote' => config('services.deploy.remote', 'origin'),
                'branch' => config('services.deploy.branch', 'main'),
                'before_commit' => null,
                'after_commit' => null,
                'changed_files' => [],
                'steps' => [],
                'executed_at' => now()->toDateTimeString(),
            ], $statusCode, $this->noStoreHeaders());
        }

        return response($message, $statusCode, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            ...$this->noStoreHeaders(),
        ]);
    }

    private function expectsJson(Request $request): bool
    {
        return $request->isMethod('POST') || $request->expectsJson();
    }

    /**
     * @return array<string, string>
     */
    private function noStoreHeaders(): array
    {
        return [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ];
    }
}
