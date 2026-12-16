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
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ModuleAiGeneratorModal extends Component
{
    use WithFileUploads;

    private const SESSION_MODEL = 'ai.module_generator.model';

    public string $module = '';

    public string $moduleLabel = '';

    public string $hint = '';

    public bool $requiresProject = false;

    public bool $allowsProject = false;

    public bool $showModal = false;

    public string $projectId = '';

    public string $model = '';

    public string $prompt = '';

    /**
     * @var array<int, UploadedFile>
     */
    public array $contextFiles = [];

    public int $contextInputKey = 0;

    /**
     * @var array<int, string>
     */
    public array $models = [];

    public ?string $modelsError = null;

    public ?string $errorMessage = null;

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

    public function mount(string $module): void
    {
        try {
            $meta = $this->generator->moduleMeta($module);
        } catch (AiException) {
            abort(404);
        }

        $this->module = $module;
        $this->moduleLabel = (string) $meta['label'];
        $this->hint = (string) $meta['hint'];
        $this->requiresProject = (bool) $meta['requires_project'];
        $this->allowsProject = (bool) $meta['allows_project'];

        $storedModel = session(self::SESSION_MODEL);
        $this->model = is_string($storedModel) && trim($storedModel) !== ''
            ? trim($storedModel)
            : $this->aiClient->defaultModel();
    }

    #[On('open-ai-generator')]
    public function open(?string $module = null): void
    {
        Gate::authorize('use-ai');

        if ($module !== null && $module !== '' && $module !== $this->module) {
            return;
        }

        $this->resetValidation();
        $this->errorMessage = null;
        $this->showModal = true;

        if ($this->models === [] && $this->modelsError === null) {
            $this->loadModels();
        }
    }

    public function close(): void
    {
        Gate::authorize('use-ai');

        $this->showModal = false;
        $this->cleanupState();
    }

    public function updatedShowModal(bool $value): void
    {
        if (! $value) {
            $this->cleanupState();
        }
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

    public function generate(): void
    {
        Gate::authorize('use-ai');

        $this->resetValidation();
        $this->errorMessage = null;

        $this->prompt = trim($this->prompt);
        $this->projectId = trim($this->projectId);
        $this->model = trim($this->model);

        $rules = [
            'prompt' => ['required', 'string', 'max:8000'],
            'model' => ['required', 'string', 'max:200'],
        ];

        if (filled($this->projectId)) {
            $rules['projectId'] = [
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ];
        }

        $this->validate($rules, [
            'prompt.required' => 'Describe lo que deseas generar.',
            'prompt.max' => 'La descripción no puede superar los 8000 caracteres.',
            'model.required' => 'Selecciona o escribe un modelo de IA.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
        ]);

        if ($this->models !== [] && ! in_array($this->model, $this->models, true)) {
            $this->addError('model', 'El modelo seleccionado no está disponible. Actualiza el listado de modelos.');

            return;
        }

        $projectIdInt = null;

        if (filled($this->projectId)) {
            $projectIdInt = (int) $this->projectId;
        }

        if ($this->requiresProject && $projectIdInt === null) {
            $this->addError('projectId', 'Selecciona un proyecto asociado para este módulo.');

            return;
        }

        session([self::SESSION_MODEL => $this->model]);

        $contextText = '';

        if ($this->contextFiles !== []) {
            try {
                $context = $this->extractor->extractMany($this->contextFiles, 'contextFiles');
                $contextText = (string) $context['combined'];
            } catch (ValidationException $exception) {
                $this->addErrorsFromValidation($exception, 'contextFiles');

                return;
            }
        }

        try {
            $result = $this->generator->generate(
                $this->module,
                $this->prompt,
                $projectIdInt,
                $contextText,
                $this->model,
            );
        } catch (AiException $exception) {
            $this->failWith($exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $message = (string) collect($exception->errors())->flatten()->first();
            $this->failWith($message !== '' ? $message : 'La IA devolvió datos incompletos. Intenta describir mejor la solicitud.');

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->failWith('Ocurrió un error inesperado al generar con IA. Inténtalo nuevamente.');

            return;
        }

        $data = $result['data'];

        if (! is_array($data)) {
            $this->failWith('La IA no devolvió datos válidos para el módulo.');

            return;
        }

        $this->dispatch(
            'ai-prefill-'.$this->module,
            data: $data,
            projectId: $projectIdInt,
        );

        $this->showModal = false;
        $this->prompt = '';
        $this->cleanupState();

        $this->dispatch(
            'toast',
            type: 'success',
            message: 'Propuesta generada. Revisa y ajusta los datos antes de guardar.',
        );
    }

    public function render(): View
    {
        $projects = ($this->showModal && $this->allowsProject)
            ? RecordVisibility::apply(Project::query())
                ->orderBy('name')
                ->get(['id', 'code', 'name'])
            : collect();

        return view('livewire.ai.module-ai-generator-modal', [
            'projects' => $projects,
        ]);
    }

    private function loadModels(bool $forceRefresh = false): void
    {
        $this->modelsError = null;

        try {
            $models = $this->aiClient->listModels($forceRefresh);
        } catch (AiException $exception) {
            $this->models = [];
            $this->modelsError = $exception->getMessage();

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->models = [];
            $this->modelsError = 'No se pudo consultar el listado de modelos de IA. Inténtalo nuevamente.';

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
        session([self::SESSION_MODEL => $this->model]);
    }

    private function cleanupState(): void
    {
        foreach ($this->contextFiles as $file) {
            if ($file instanceof UploadedFile) {
                $this->extractor->deleteTemporaryFile($file);
            }
        }

        $this->contextFiles = [];
        $this->contextInputKey++;
        $this->errorMessage = null;
        $this->resetValidation();
    }

    private function failWith(string $message): void
    {
        $this->errorMessage = $message;
        $this->dispatch('toast', type: 'error', message: $message);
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
