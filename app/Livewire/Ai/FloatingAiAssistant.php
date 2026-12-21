<?php

declare(strict_types=1);

namespace App\Livewire\Ai;

use App\Exceptions\AiException;
use App\Models\Project;
use App\Services\AiClientService;
use App\Services\AiModuleGeneratorService;
use App\Services\DocumentContextExtractorService;
use App\Support\RecordVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class FloatingAiAssistant extends Component
{
    use WithFileUploads;

    private const SESSION_MESSAGES = 'ai.floating.messages';

    private const SESSION_PREVIEW = 'ai.floating.preview';

    private const SESSION_MODEL = 'ai.floating.model';

    private const SESSION_DEFAULT_MODEL = 'ai.floating.default_model';

    private const MAX_HISTORY = 30;

    public bool $isOpen = false;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $messages = [];

    public string $input = '';

    /**
     * @var array<int, UploadedFile>
     */
    public array $contextFiles = [];

    public int $contextInputKey = 0;

    public string $projectId = '';

    /**
     * @var array<int, string>
     */
    public array $models = [];

    public string $model = '';

    public ?string $modelsError = null;

    public ?string $errorMessage = null;

    /**
     * @var array{module: string, label: string, summary: string, data: array<string, mixed>, preview: array{title: string, lines: array<int, array{label: string, value: string}>}}|null
     */
    public ?array $preview = null;

    /**
     * @var array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}|null
     */
    public ?array $lastSaved = null;

    protected AiClientService $aiClient;

    protected AiModuleGeneratorService $generator;

    protected DocumentContextExtractorService $extractor;

    public function boot(
        AiClientService $aiClient,
        AiModuleGeneratorService $generator,
        DocumentContextExtractorService $extractor,
    ): void {
        $this->aiClient = $aiClient;
        $this->generator = $generator;
        $this->extractor = $extractor;
    }

    public function mount(): void
    {
        if (
            ! Auth::check()
            || ! Auth::user()?->hasAnyRole(['admin', 'colaborador'])
        ) {
            return;
        }

        $this->loadSessionState();
    }

    public function open(): void
    {
        Gate::authorize('use-ai');

        $this->isOpen = true;
        $this->errorMessage = null;

        if ($this->models === [] && $this->modelsError === null) {
            $this->loadModels();
        }
    }

    #[On('ai-default-model-updated')]
    public function useConfiguredDefaultModel(): void
    {
        $this->model = $this->aiClient->defaultModel();

        if ($this->models !== [] && ! in_array($this->model, $this->models, true)) {
            $this->models[] = $this->model;
        }

        $this->rememberModelSelection();
    }

    public function close(): void
    {
        Gate::authorize('use-ai');

        $this->isOpen = false;
        $this->errorMessage = null;
    }

    public function refreshModels(): void
    {
        Gate::authorize('use-ai');

        $this->loadModels(true);

        if ($this->modelsError !== null) {
            $this->dispatch('toast', type: 'error', message: $this->modelsError);

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Listado de modelos actualizado.');
    }

    public function updatedContextFiles(): void
    {
        Gate::authorize('use-ai');

        $this->resetValidation('contextFiles');
        $valid = [];

        foreach ($this->contextFiles as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            try {
                $this->extractor->validateFile($file, 'contextFiles');
                $valid[] = $file;
            } catch (ValidationException $exception) {
                $this->addErrorsFromValidation($exception, 'contextFiles');
                $this->extractor->deleteTemporaryFile($file);
            }
        }

        $this->contextFiles = array_values($valid);
    }

    public function removeContextFile(int $index): void
    {
        Gate::authorize('use-ai');

        if (! array_key_exists($index, $this->contextFiles)) {
            return;
        }

        $file = $this->contextFiles[$index];

        if ($file instanceof UploadedFile) {
            $this->extractor->deleteTemporaryFile($file);
        }

        unset($this->contextFiles[$index]);
        $this->contextFiles = array_values($this->contextFiles);
        $this->contextInputKey++;
        $this->resetValidation('contextFiles');
    }

    public function sendMessage(): void
    {
        Gate::authorize('use-ai');

        $this->resetValidation();
        $this->errorMessage = null;
        $this->lastSaved = null;

        $this->input = trim($this->input);

        $this->validate([
            'input' => ['required', 'string', 'max:8000'],
        ], [
            'input.required' => 'Escribe una solicitud para la IA.',
            'input.max' => 'La solicitud no puede superar los 8000 caracteres.',
        ]);

        $prompt = $this->input;

        $this->model = trim($this->model);

        if ($this->model === '') {
            $this->addError('model', 'Selecciona un modelo de IA.');

            return;
        }

        if ($this->models !== [] && ! in_array($this->model, $this->models, true)) {
            $this->addError('model', 'El modelo seleccionado no está disponible. Actualiza el listado de modelos.');

            return;
        }

        $this->rememberModelSelection();

        $project = null;
        $projectIdInt = null;

        if (filled($this->projectId)) {
            if (! is_numeric($this->projectId)) {
                $this->addError('projectId', 'El proyecto seleccionado no es válido.');

                return;
            }

            $project = RecordVisibility::apply(Project::query())
                ->find((int) $this->projectId);

            if ($project === null) {
                $this->projectId = '';
                $this->addError('projectId', 'El proyecto seleccionado no existe o fue eliminado.');

                return;
            }

            $projectIdInt = (int) $project->id;
        }

        $context = ['items' => [], 'combined' => '', 'truncated' => false];
        $contextLabels = [];

        if ($this->contextFiles !== []) {
            try {
                $context = $this->extractor->extractMany($this->contextFiles, 'contextFiles');
            } catch (ValidationException $exception) {
                $this->addErrorsFromValidation($exception, 'contextFiles');

                return;
            }

            if ((bool) ($context['truncated'] ?? false)) {
                $this->addError(
                    'contextFiles',
                    'El documento es demasiado extenso y su contenido se recortaría. Divide el archivo o reduce su tamaño para conservar todos los datos.',
                );
                $this->cleanupContextFiles();

                return;
            }

            $contextLabels = array_map(
                static fn (array $item): string => (string) $item['name'],
                $context['items'],
            );

            $this->cleanupContextFiles();
        }

        $systemPrompt = $this->generator->chatSystemPrompt($project, (string) $context['combined']);
        $chatMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach (array_slice($this->messages, -10) as $entry) {
            $role = is_array($entry) ? (string) ($entry['role'] ?? '') : '';
            $content = is_array($entry) ? trim((string) ($entry['content'] ?? '')) : '';

            if (! in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }

            $chatMessages[] = [
                'role' => $role,
                'content' => Str::limit($content, 3000, '…'),
            ];
        }

        $userContent = "Solicitud del usuario:\n".$prompt;

        if ($context['combined'] !== '') {
            $userContent .= "\n\nContexto de archivos adjuntos:\n".$context['combined'];
        }

        if (is_array($this->preview) && isset($this->preview['module'], $this->preview['data'])) {
            $previewJson = json_encode([
                'module' => $this->preview['module'],
                'summary' => $this->preview['summary'] ?? '',
                'data' => $this->preview['data'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if (is_string($previewJson) && strlen($previewJson) <= 8000) {
                $userContent .= "\n\nPropuesta pendiente actual (modifícala si el usuario lo solicita):\n".$previewJson;
            }
        }

        $chatMessages[] = ['role' => 'user', 'content' => $userContent];

        try {
            $raw = $this->aiClient->chat(
                $chatMessages,
                $this->model,
                (float) config('ai.temperature', 0.2),
            );
            $payload = AiClientService::extractJson($raw);
            $repairPrompt = $this->requirementCoverageRepairPrompt($context, $payload);

            if ($repairPrompt !== null) {
                $chatMessages[] = ['role' => 'assistant', 'content' => $raw];
                $chatMessages[] = ['role' => 'user', 'content' => $repairPrompt];
                $raw = $this->aiClient->chat(
                    $chatMessages,
                    $this->model,
                    (float) config('ai.temperature', 0.2),
                );
                $payload = AiClientService::extractJson($raw);
                $repairPrompt = $this->requirementCoverageRepairPrompt($context, $payload);

                if ($repairPrompt !== null) {
                    throw new AiException('La IA no pudo conservar todos los requisitos del documento adjunto. '.$repairPrompt);
                }
            }
        } catch (AiException $exception) {
            $this->failWith($exception->getMessage());

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->failWith('Ocurrió un error inesperado al consultar la IA. Inténtalo nuevamente.');

            return;
        }

        $reply = is_string($payload['reply'] ?? null) ? trim($payload['reply']) : '';
        $summary = is_string($payload['summary'] ?? null) ? trim($payload['summary']) : '';
        $module = is_string($payload['module'] ?? null) ? trim($payload['module']) : '';
        $data = $payload['data'] ?? null;
        $modules = $this->generator->modules();
        $hasProposal = false;
        $moduleLabel = null;

        if ($module !== '' && array_key_exists($module, $modules) && is_array($data) && $data !== []) {
            try {
                $normalized = $this->generator->normalize($module, $data, $projectIdInt, false);
                $previewData = $this->generator->preview($module, $normalized);
                $moduleLabel = $modules[$module]['label'];

                $this->preview = [
                    'module' => $module,
                    'label' => $moduleLabel,
                    'summary' => $summary !== '' ? $summary : (string) ($previewData['title'] ?? ''),
                    'data' => $normalized,
                    'preview' => $previewData,
                ];

                $this->persistPreview();
                $hasProposal = true;
            } catch (AiException $exception) {
                $this->errorMessage = $exception->getMessage();
                $reply = $reply !== ''
                    ? $reply."\n\n⚠️ ".$exception->getMessage()
                    : $exception->getMessage();
            }
        } elseif ($reply === '') {
            $reply = 'No pude identificar un registro para crear con esa solicitud. Indícame el módulo y los datos principales que deseas registrar.';
        }

        $userMessage = $prompt;

        if ($contextLabels !== []) {
            $userMessage .= "\n\n📎 Contexto adjunto: ".implode(', ', $contextLabels);
        }

        $this->appendMessage('user', $userMessage);

        $assistantExtra = [];

        if ($hasProposal && $moduleLabel !== null) {
            $assistantExtra['module_label'] = $moduleLabel;
        }

        if ($reply !== '') {
            $this->appendMessage('assistant', $reply, $assistantExtra);
        } elseif ($hasProposal && $moduleLabel !== null) {
            $this->appendMessage(
                'assistant',
                'He preparado una propuesta de '.$moduleLabel.'. Revísala y confírmala si es correcta.',
                $assistantExtra,
            );
        }

        $this->input = '';
    }

    public function confirmSave(): void
    {
        Gate::authorize('use-ai');

        $this->resetValidation();
        $this->errorMessage = null;

        if (
            ! is_array($this->preview)
            || ! isset($this->preview['module'], $this->preview['data'])
            || ! is_array($this->preview['data'])
        ) {
            $this->errorMessage = 'No hay una propuesta pendiente por guardar.';

            return;
        }

        $user = Auth::user();

        if ($user === null) {
            abort(403);
        }

        $projectIdInt = null;

        if (filled($this->projectId)) {
            if (! is_numeric($this->projectId)) {
                $this->addError('projectId', 'El proyecto seleccionado no es válido.');

                return;
            }

            $project = RecordVisibility::apply(Project::query())
                ->find((int) $this->projectId);

            if ($project === null) {
                $this->projectId = '';
                $this->addError('projectId', 'El proyecto seleccionado no existe o fue eliminado.');

                return;
            }

            $projectIdInt = (int) $project->id;
        }

        try {
            $result = $this->generator->createRecord(
                (string) $this->preview['module'],
                $this->preview['data'],
                $projectIdInt,
                (int) $user->getKey(),
                (string) $user->name,
            );
        } catch (AiException $exception) {
            $this->failWith($exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $this->addErrorsFromValidation($exception, 'preview');
            $this->errorMessage = (string) collect($exception->errors())->flatten()->first();
            $this->dispatch('toast', type: 'error', message: $this->errorMessage);

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->failWith('No se pudo guardar el registro. Inténtalo nuevamente o créalo desde el módulo.');

            return;
        }

        $this->preview = null;
        session()->forget(self::SESSION_PREVIEW);
        $this->lastSaved = $result;

        $this->appendMessage(
            'assistant',
            'Registro guardado en el sistema: '.$result['label'].'.',
            ['kind' => 'saved', 'module_label' => $result['label']],
        );

        $this->dispatch('refresh-module-data');
        $this->dispatch('toast', type: 'success', message: $result['label'].' guardado correctamente.');
    }

    public function dismissPreview(): void
    {
        Gate::authorize('use-ai');

        $this->preview = null;
        $this->errorMessage = null;
        session()->forget(self::SESSION_PREVIEW);
    }

    public function dismissSaved(): void
    {
        Gate::authorize('use-ai');

        $this->lastSaved = null;
    }

    public function clearHistory(): void
    {
        Gate::authorize('use-ai');

        $this->cleanupContextFiles();
        $this->messages = [];
        $this->preview = null;
        $this->lastSaved = null;
        $this->errorMessage = null;
        $this->input = '';
        $this->resetValidation();

        session()->forget([self::SESSION_MESSAGES, self::SESSION_PREVIEW]);

        $this->dispatch('toast', type: 'success', message: 'Historial del asistente limpiado.');
    }

    public function render(): View
    {
        $canUseAi = Auth::user()?->hasAnyRole(['admin', 'colaborador']) ?? false;

        $projects = ($this->isOpen && $canUseAi)
            ? RecordVisibility::apply(Project::query())
                ->orderBy('name')
                ->get(['id', 'code', 'name'])
            : collect();

        $previewRequiresProject = false;

        if (is_array($this->preview) && is_string($this->preview['module'] ?? null)) {
            $modules = $this->generator->modules();
            $previewRequiresProject = (bool) ($modules[$this->preview['module']]['requires_project'] ?? false);
        }

        return view('livewire.ai.floating-ai-assistant', [
            'projects' => $projects,
            'previewRequiresProject' => $previewRequiresProject,
        ]);
    }

    private function loadSessionState(): void
    {
        $storedMessages = session(self::SESSION_MESSAGES, []);

        if (is_array($storedMessages)) {
            $this->messages = array_values(array_filter(
                $storedMessages,
                static fn (mixed $item): bool => is_array($item)
                    && isset($item['role'], $item['content'])
                    && in_array($item['role'], ['user', 'assistant'], true),
            ));
        }

        $storedPreview = session(self::SESSION_PREVIEW);

        if (
            is_array($storedPreview)
            && is_string($storedPreview['module'] ?? null)
            && isset($storedPreview['data'])
            && is_array($storedPreview['data'])
            && array_key_exists($storedPreview['module'], $this->generator->modules())
        ) {
            $this->preview = $storedPreview;
        }

        $this->restoreModelSelection();
    }

    private function loadModels(bool $forceRefresh = false): void
    {
        $this->modelsError = null;

        try {
            $models = $this->aiClient->listModels($forceRefresh);
        } catch (AiException $exception) {
            $this->models = [];
            $this->model = $this->aiClient->defaultModel();
            $this->modelsError = $exception->getMessage();
            $this->rememberModelSelection();

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->models = [];
            $this->model = $this->aiClient->defaultModel();
            $this->modelsError = 'No se pudo consultar el listado de modelos de IA. Inténtalo nuevamente.';
            $this->rememberModelSelection();

            return;
        }

        $this->models = $models;
        $preferred = trim($this->model);

        if ($preferred === '' || ! in_array($preferred, $models, true)) {
            $configured = $this->aiClient->defaultModel();
            $preferred = $configured !== '' && in_array($configured, $models, true)
                ? $configured
                : $models[0];
        }

        $this->model = $preferred;
        $this->rememberModelSelection();
    }

    private function restoreModelSelection(): void
    {
        $configuredModel = $this->aiClient->defaultModel();
        $storedConfiguredModel = session(self::SESSION_DEFAULT_MODEL);
        $storedModel = session(self::SESSION_MODEL);

        $this->model = is_string($storedConfiguredModel)
            && $storedConfiguredModel === $configuredModel
            && is_string($storedModel)
            && trim($storedModel) !== ''
                ? trim($storedModel)
                : $configuredModel;

        $this->rememberModelSelection();
    }

    private function rememberModelSelection(): void
    {
        $configuredModel = $this->aiClient->defaultModel();
        $selectedModel = trim($this->model);

        if ($selectedModel === '') {
            $selectedModel = $configuredModel;
            $this->model = $configuredModel;
        }

        session([
            self::SESSION_MODEL => $selectedModel,
            self::SESSION_DEFAULT_MODEL => $configuredModel,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function appendMessage(string $role, string $content, array $extra = []): void
    {
        $this->messages[] = array_merge([
            'role' => $role,
            'content' => $content,
        ], $extra);

        if (count($this->messages) > self::MAX_HISTORY) {
            $this->messages = array_slice($this->messages, -self::MAX_HISTORY);
            $this->messages = array_values($this->messages);
        }

        session([self::SESSION_MESSAGES => $this->messages]);
    }

    private function persistPreview(): void
    {
        if ($this->preview === null) {
            session()->forget(self::SESSION_PREVIEW);

            return;
        }

        session([self::SESSION_PREVIEW => $this->preview]);
    }

    private function cleanupContextFiles(): void
    {
        foreach ($this->contextFiles as $file) {
            if ($file instanceof UploadedFile) {
                $this->extractor->deleteTemporaryFile($file);
            }
        }

        $this->contextFiles = [];
        $this->contextInputKey++;
    }

    private function failWith(string $message): void
    {
        $this->errorMessage = $message;
        $this->dispatch('toast', type: 'error', message: $message);
    }

    /**
     * @param  array{items: array<int, array<string, mixed>>, combined: string, truncated: bool}  $context
     * @param  array<string, mixed>|array<int, mixed>  $payload
     */
    private function requirementCoverageRepairPrompt(array $context, array $payload): ?string
    {
        $module = is_string($payload['module'] ?? null) ? trim($payload['module']) : '';
        $data = $payload['data'] ?? null;

        if (
            $module !== AiModuleGeneratorService::MODULE_REQUIREMENTS_SPECS
            || ! is_array($data)
            || trim((string) $context['combined']) === ''
        ) {
            return null;
        }

        return $this->generator->requirementCoverageRepairPrompt((string) $context['combined'], $data);
    }

    private function addErrorsFromValidation(ValidationException $exception, string $fallbackKey): void
    {
        $errors = $exception->errors();

        if ($errors === []) {
            $this->addError($fallbackKey, $exception->getMessage());

            return;
        }

        foreach ($errors as $key => $messages) {
            foreach ((array) $messages as $message) {
                $this->addError((string) $key, (string) $message);
            }
        }
    }
}
