<?php

declare(strict_types=1);

namespace App\Livewire\Ai;

use App\Exceptions\AiException;
use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
use App\Models\Task;
use App\Services\AiClientService;
use App\Services\AiModuleGeneratorService;
use App\Services\DocumentContextExtractorService;
use App\Support\RecordVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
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

    public string $requirementSpecId = '';

    /**
     * @var array<int, array{title: string, description: string, priority: string, status: string, dueDate: string, requirement_spec_id: ?int, requirement_type: ?string, requirement_code: ?string, requirement_name: ?string, source: string, selected: bool}>
     */
    public array $taskProposals = [];

    public bool $hasTaskPreview = false;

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

        if ($this->module === AiModuleGeneratorService::MODULE_TASKS) {
            $this->resetTaskPreview();
            $this->syncRequirementSpecSelection();
        }

        $this->showModal = true;

        if ($this->models === [] && $this->modelsError === null) {
            $this->loadModels();
        }
    }

    public function updatedProjectId(mixed $value): void
    {
        if ($this->module !== AiModuleGeneratorService::MODULE_TASKS) {
            return;
        }

        $this->resetTaskPreview();
        $this->requirementSpecId = '';
        $this->resetValidation('projectId');
        $this->resetValidation('requirementSpecId');
        $this->syncRequirementSpecSelection();
    }

    public function updatedRequirementSpecId(mixed $value): void
    {
        if ($this->module !== AiModuleGeneratorService::MODULE_TASKS) {
            return;
        }

        $this->resetTaskPreview();
        $this->resetValidation('requirementSpecId');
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

        if ($this->module === AiModuleGeneratorService::MODULE_TASKS) {
            $this->generateTaskProposals();

            return;
        }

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

                if ((bool) ($context['truncated'] ?? false)) {
                    $this->addError(
                        'contextFiles',
                        'El documento es demasiado extenso y su contenido se recortaría. Divide el archivo o reduce su tamaño para conservar todos los requisitos.',
                    );

                    return;
                }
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

    public function createGeneratedTasks(): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', Task::class);

        $this->resetValidation();
        $this->errorMessage = null;
        $this->projectId = trim($this->projectId);

        if (
            $this->module !== AiModuleGeneratorService::MODULE_TASKS
            || ! $this->hasTaskPreview
            || $this->taskProposals === []
        ) {
            $this->failWith('No hay tareas propuestas para crear. Genera una nueva propuesta.');

            return;
        }

        $projectId = ctype_digit($this->projectId) ? (int) $this->projectId : null;
        $projectExists = $projectId !== null
            && RecordVisibility::apply(Project::query())->whereKey($projectId)->exists();

        if (! $projectExists) {
            $this->failWith('El proyecto seleccionado no existe o fue eliminado. Vuelve a generar la propuesta.');

            return;
        }

        $selectedProposals = [];

        foreach ($this->taskProposals as $proposal) {
            if (! is_array($proposal) || ! (bool) ($proposal['selected'] ?? false)) {
                continue;
            }

            unset($proposal['selected']);
            $selectedProposals[] = $proposal;
        }

        if ($selectedProposals === []) {
            $this->addError('taskProposals', 'Selecciona al menos una tarea para crear.');

            return;
        }

        try {
            $result = $this->generator->createTasks(
                $selectedProposals,
                (int) $projectId,
                (int) Auth::id(),
            );
        } catch (AiException $exception) {
            $this->failWith($exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $message = (string) collect($exception->errors())->flatten()->first();
            $this->failWith($message !== '' ? $message : 'Las tareas propuestas tienen datos incompletos. Vuelve a generarlas.');

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->failWith('Ocurrió un error inesperado al crear las tareas. Inténtalo nuevamente.');

            return;
        }

        $this->dispatch('refresh-module-data');
        $this->dispatch(
            'toast',
            type: 'success',
            message: $result['count'] === 1
                ? 'Tarea creada exitosamente.'
                : sprintf('%d tareas creadas exitosamente.', $result['count']),
        );

        $this->showModal = false;
        $this->prompt = '';
        $this->cleanupState();
    }

    public function backToTaskForm(): void
    {
        Gate::authorize('use-ai');

        $this->resetTaskPreview();
        $this->resetValidation();
        $this->errorMessage = null;
    }

    public function selectAllTaskProposals(bool $selected = true): void
    {
        Gate::authorize('use-ai');

        if (! $this->hasTaskPreview) {
            return;
        }

        foreach ($this->taskProposals as $index => $proposal) {
            if (! is_array($proposal)) {
                continue;
            }

            $this->taskProposals[$index]['selected'] = $selected;
        }

        $this->resetValidation('taskProposals');
    }

    public function render(): View
    {
        $isTasksModule = $this->module === AiModuleGeneratorService::MODULE_TASKS;
        $projects = ($this->showModal && $this->allowsProject)
            ? RecordVisibility::apply(Project::query())
                ->orderBy('name')
                ->get(['id', 'code', 'name'])
            : collect();

        $requirementSpecs = collect();
        $selectedRequirementSpec = null;
        $projectId = trim($this->projectId);

        if (
            $this->showModal
            && $isTasksModule
            && ctype_digit($projectId)
            && $projects->contains(fn ($project): bool => (int) $project->id === (int) $projectId)
        ) {
            $requirementSpecs = $this->requirementSpecsForProject((int) $projectId);

            if ($requirementSpecs->isNotEmpty()) {
                $selectedRequirementSpec = $requirementSpecs->firstWhere('id', (int) $this->requirementSpecId)
                    ?? $requirementSpecs->first();
            }
        }

        return view('livewire.ai.module-ai-generator-modal', [
            'projects' => $projects,
            'isTasksModule' => $isTasksModule,
            'requirementSpecs' => $requirementSpecs,
            'selectedRequirementSpec' => $selectedRequirementSpec,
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

    private function generateTaskProposals(): void
    {
        $this->resetValidation();
        $this->errorMessage = null;
        $this->prompt = trim($this->prompt);
        $this->projectId = trim($this->projectId);
        $this->model = trim($this->model);
        $this->requirementSpecId = trim($this->requirementSpecId);

        $projectId = ctype_digit($this->projectId) ? (int) $this->projectId : null;
        $project = $projectId !== null
            ? RecordVisibility::apply(Project::query())->find($projectId)
            : null;
        $availableSpecs = $project !== null
            ? $this->requirementSpecsForProject($project->id)
            : collect();

        if ($availableSpecs->isNotEmpty() && $this->requirementSpecId === '') {
            $this->requirementSpecId = (string) $availableSpecs->first()->id;
        }

        $rules = [
            'projectId' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'model' => ['required', 'string', 'max:200'],
        ];

        if ($availableSpecs->isNotEmpty()) {
            $rules['prompt'] = ['nullable', 'string', 'max:8000'];
            $rules['requirementSpecId'] = [
                'required',
                'integer',
                Rule::exists('software_requirement_specs', 'id')
                    ->whereNull('deleted_at')
                    ->where('project_id', (int) $project->id)
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ];
        } else {
            $rules['prompt'] = ['required', 'string', 'max:8000'];
            $rules['requirementSpecId'] = ['nullable'];
        }

        $this->validate($rules, [
            'projectId.required' => 'Selecciona un proyecto asociado para generar las tareas.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
            'prompt.required' => 'Describe qué tareas deseas generar o selecciona un ERS del proyecto.',
            'prompt.max' => 'La descripción no puede superar los 8000 caracteres.',
            'model.required' => 'Selecciona o escribe un modelo de IA.',
            'requirementSpecId.required' => 'Selecciona el ERS que la IA debe leer.',
            'requirementSpecId.integer' => 'El ERS seleccionado no es válido.',
            'requirementSpecId.exists' => 'El ERS seleccionado no está disponible para el proyecto.',
        ]);

        if ($this->models !== [] && ! in_array($this->model, $this->models, true)) {
            $this->addError('model', 'El modelo seleccionado no está disponible. Actualiza el listado de modelos.');

            return;
        }

        if ($project === null) {
            $this->addError('projectId', 'El proyecto seleccionado no existe o fue eliminado.');

            return;
        }

        $selectedSpec = $availableSpecs->isNotEmpty()
            ? $availableSpecs->firstWhere('id', (int) $this->requirementSpecId)
            : null;

        if ($availableSpecs->isNotEmpty() && $selectedSpec === null) {
            $this->addError('requirementSpecId', 'El ERS seleccionado no está disponible para el proyecto.');

            return;
        }

        session([self::SESSION_MODEL => $this->model]);

        $contextText = '';

        if ($this->contextFiles !== []) {
            try {
                $context = $this->extractor->extractMany($this->contextFiles, 'contextFiles');
                $contextText = (string) $context['combined'];

                if ((bool) ($context['truncated'] ?? false)) {
                    $this->addError(
                        'contextFiles',
                        'El documento es demasiado extenso y su contenido se recortaría. Divide el archivo o reduce su tamaño para conservar todos los requisitos.',
                    );

                    return;
                }
            } catch (ValidationException $exception) {
                $this->addErrorsFromValidation($exception, 'contextFiles');

                return;
            }
        }

        try {
            $proposals = $this->generator->generateTasks(
                $project,
                $selectedSpec,
                $this->prompt,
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

        $this->taskProposals = array_map(
            static fn (array $proposal): array => [...$proposal, 'selected' => true],
            $proposals,
        );
        $this->hasTaskPreview = true;
    }

    private function resetTaskPreview(): void
    {
        $this->taskProposals = [];
        $this->hasTaskPreview = false;
    }

    private function syncRequirementSpecSelection(): void
    {
        $projectId = trim($this->projectId);

        if (! ctype_digit($projectId)) {
            $this->requirementSpecId = '';

            return;
        }

        $specs = $this->requirementSpecsForProject((int) $projectId);

        if ($specs->isEmpty()) {
            $this->requirementSpecId = '';

            return;
        }

        $validIds = $specs->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all();

        if (! in_array(trim($this->requirementSpecId), $validIds, true)) {
            $this->requirementSpecId = (string) $specs->first()->id;
        }
    }

    /**
     * @return EloquentCollection<int, SoftwareRequirementSpec>
     */
    private function requirementSpecsForProject(int $projectId): EloquentCollection
    {
        return RecordVisibility::apply(SoftwareRequirementSpec::query())
            ->where('project_id', $projectId)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get([
                'id',
                'project_id',
                'code',
                'title',
                'version',
                'status',
                'issue_date',
                'functional_requirements',
                'non_functional_requirements',
            ]);
    }

    private function cleanupState(): void
    {
        $this->resetTaskPreview();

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
