<?php

declare(strict_types=1);

namespace App\Livewire\Ai;

use App\Exceptions\AiException;
use App\Models\DailyLog;
use App\Models\DailyLogItem;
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

    private const SESSION_DEFAULT_MODEL = 'ai.module_generator.default_model';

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
     * @var array<int, array<string, mixed>>
     */
    public array $dailyLogDays = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $dailyLogTaskUpdates = [];

    public bool $hasDailyLogPreview = false;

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

        $this->restoreModelSelection();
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
        } elseif ($this->module === AiModuleGeneratorService::MODULE_DAILY_LOGS) {
            $this->resetDailyLogPreview();
        }

        $this->showModal = true;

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

        if ($this->module === AiModuleGeneratorService::MODULE_DAILY_LOGS) {
            $this->generateDailyLogProposals();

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

        $this->rememberModelSelection();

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

    public function createGeneratedDailyLogs(): void
    {
        Gate::authorize('use-ai');
        Gate::authorize('create', DailyLog::class);

        $this->resetValidation();
        $this->errorMessage = null;

        if (
            $this->module !== AiModuleGeneratorService::MODULE_DAILY_LOGS
            || ! $this->hasDailyLogPreview
            || $this->dailyLogDays === []
        ) {
            $this->failWith('No hay días propuestos para registrar. Genera una nueva propuesta.');

            return;
        }

        $selectedDays = [];

        foreach ($this->dailyLogDays as $day) {
            if (! is_array($day) || ! (bool) ($day['selected'] ?? false)) {
                continue;
            }

            $selectedItems = [];

            if (! (bool) ($day['isNonWorkingDay'] ?? false) && is_array($day['items'] ?? null)) {
                foreach ($day['items'] as $item) {
                    if (! is_array($item) || ! (bool) ($item['selected'] ?? true)) {
                        continue;
                    }

                    $item['selected'] = true;
                    $selectedItems[] = $item;
                }
            }

            $day['selected'] = true;
            $day['items'] = $selectedItems;
            $selectedDays[] = $day;
        }

        if ($selectedDays === []) {
            $this->addError('dailyLogDays', 'Selecciona al menos un día para registrar en el seguimiento diario.');

            return;
        }

        $selectedUpdates = [];

        foreach ($this->dailyLogTaskUpdates as $update) {
            if (! is_array($update) || ! (bool) ($update['selected'] ?? true)) {
                continue;
            }

            $selectedUpdates[] = $update;
        }

        if ($selectedUpdates !== []) {
            $taskIds = [];

            foreach ($selectedUpdates as $update) {
                $taskId = $update['task_id'] ?? null;

                if (is_numeric($taskId)) {
                    $taskIds[] = (int) $taskId;
                }
            }

            $tasks = $taskIds !== []
                ? RecordVisibility::apply(Task::query())
                    ->whereIn('id', array_values(array_unique($taskIds)))
                    ->get()
                    ->keyBy('id')
                : collect();

            foreach ($selectedUpdates as $update) {
                $taskId = $update['task_id'] ?? null;
                $task = is_numeric($taskId) ? $tasks->get((int) $taskId) : null;

                if ($task === null) {
                    $this->failWith('Una de las tareas propuestas para actualizar ya no está disponible o fue eliminada. Vuelve a generar la propuesta.');

                    return;
                }

                Gate::authorize('update', $task);
            }
        }

        try {
            $result = $this->generator->applyDailyLogs(
                $selectedDays,
                $selectedUpdates,
                (int) Auth::id(),
            );
        } catch (AiException $exception) {
            $this->failWith($exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            $message = (string) collect($exception->errors())->flatten()->first();
            $this->failWith($message !== '' ? $message : 'Los días propuestos tienen datos incompletos. Revisa la propuesta e inténtalo nuevamente.');

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->failWith('Ocurrió un error inesperado al registrar el seguimiento diario. Inténtalo nuevamente.');

            return;
        }

        $messageParts = [];

        if ($result['created'] > 0) {
            $messageParts[] = $result['created'] === 1
                ? '1 día creado'
                : sprintf('%d días creados', $result['created']);
        }

        if ($result['updated'] > 0) {
            $messageParts[] = $result['updated'] === 1
                ? '1 día actualizado'
                : sprintf('%d días actualizados', $result['updated']);
        }

        $message = 'Seguimiento diario guardado: '.implode(' y ', $messageParts).'.';

        if ($result['tasks_updated'] > 0) {
            $message .= ' '.($result['tasks_updated'] === 1
                ? 'Se actualizó el estado de 1 tarea.'
                : sprintf('Se actualizó el estado de %d tareas.', $result['tasks_updated']));
        }

        if ($result['dates'] !== []) {
            $this->dispatch('daily-logs-ai-applied', dates: $result['dates']);
        } else {
            $this->dispatch('refresh-module-data');
        }

        $this->dispatch('toast', type: 'success', message: $message);

        $this->showModal = false;
        $this->prompt = '';
        $this->cleanupState();
    }

    public function updatedDailyLogDays(mixed $value, ?string $key = null): void
    {
        if ($key === null || $this->module !== AiModuleGeneratorService::MODULE_DAILY_LOGS) {
            return;
        }

        if (preg_match('/^(\d+)\.items\.(\d+)\.(task_id|project_id|minutes|start_time|end_time)$/', $key, $matches) !== 1) {
            return;
        }

        $dayIndex = (int) $matches[1];
        $itemIndex = (int) $matches[2];
        $field = $matches[3];

        if (
            ! isset($this->dailyLogDays[$dayIndex]['items'][$itemIndex])
            || ! is_array($this->dailyLogDays[$dayIndex]['items'][$itemIndex])
        ) {
            return;
        }

        if ($field === 'minutes') {
            $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['minutes'] = max(0, min(1440, (int) $value));
            $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['manual_minutes'] = true;

            return;
        }

        if ($field === 'start_time' || $field === 'end_time') {
            if (! empty($this->dailyLogDays[$dayIndex]['items'][$itemIndex]['manual_minutes'])) {
                return;
            }

            $item = $this->dailyLogDays[$dayIndex]['items'][$itemIndex];
            $minutes = DailyLogItem::calculateMinutes(
                filled($item['start_time'] ?? null) ? (string) $item['start_time'] : null,
                filled($item['end_time'] ?? null) ? (string) $item['end_time'] : null,
            );

            if ($minutes !== null) {
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['minutes'] = $minutes;
            }

            return;
        }

        $item = $this->dailyLogDays[$dayIndex]['items'][$itemIndex];

        if ($field === 'task_id') {
            $taskId = trim((string) $value);

            if ($taskId === '' || ! ctype_digit($taskId)) {
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_id'] = '';
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_hint'] = '';

                return;
            }

            $task = RecordVisibility::apply(Task::query())->find((int) $taskId);

            if ($task === null) {
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_id'] = '';
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_hint'] = '';

                return;
            }

            $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_id'] = (string) $task->id;
            $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['project_id'] = (string) $task->project_id;

            if (trim((string) ($item['activity'] ?? '')) === '') {
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['activity'] = (string) $task->title;
            }

            $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_hint'] = '';

            return;
        }

        $projectId = trim((string) $value);
        $projectId = ctype_digit($projectId) ? $projectId : '';
        $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['project_id'] = $projectId;
        $taskId = (int) ($item['task_id'] ?? 0);

        if ($taskId > 0) {
            $taskProjectId = RecordVisibility::apply(Task::query())
                ->whereKey($taskId)
                ->value('project_id');

            if ($taskProjectId === null || (string) $taskProjectId !== $projectId) {
                $this->dailyLogDays[$dayIndex]['items'][$itemIndex]['task_id'] = '';
            }
        }
    }

    public function selectAllDailyLogDays(bool $selected = true): void
    {
        Gate::authorize('use-ai');

        if (! $this->hasDailyLogPreview) {
            return;
        }

        foreach ($this->dailyLogDays as $index => $day) {
            if (is_array($day)) {
                $this->dailyLogDays[$index]['selected'] = $selected;
            }
        }

        $this->resetValidation('dailyLogDays');
    }

    public function selectAllDailyLogTaskUpdates(bool $selected = true): void
    {
        Gate::authorize('use-ai');

        if (! $this->hasDailyLogPreview) {
            return;
        }

        foreach ($this->dailyLogTaskUpdates as $index => $update) {
            if (is_array($update)) {
                $this->dailyLogTaskUpdates[$index]['selected'] = $selected;
            }
        }

        $this->resetValidation('dailyLogTaskUpdates');
    }

    public function backToDailyLogForm(): void
    {
        Gate::authorize('use-ai');

        $this->resetDailyLogPreview();
        $this->resetValidation();
        $this->errorMessage = null;
    }

    public function render(): View
    {
        $isTasksModule = $this->module === AiModuleGeneratorService::MODULE_TASKS;
        $isDailyLogsModule = $this->module === AiModuleGeneratorService::MODULE_DAILY_LOGS;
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

        $previewTasks = ($this->showModal && $isDailyLogsModule)
            ? RecordVisibility::apply(Task::query())
                ->orderBy('code')
                ->get(['id', 'project_id', 'code', 'title', 'status'])
            : collect();

        return view('livewire.ai.module-ai-generator-modal', [
            'projects' => $projects,
            'isTasksModule' => $isTasksModule,
            'isDailyLogsModule' => $isDailyLogsModule,
            'requirementSpecs' => $requirementSpecs,
            'selectedRequirementSpec' => $selectedRequirementSpec,
            'previewTasks' => $previewTasks,
        ]);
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

        $this->rememberModelSelection();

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

    private function generateDailyLogProposals(): void
    {
        $this->resetValidation();
        $this->errorMessage = null;
        $this->resetDailyLogPreview();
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
            'prompt.required' => 'Describe el resumen de actividades que deseas registrar en el seguimiento diario.',
            'prompt.max' => 'La descripción no puede superar los 8000 caracteres.',
            'model.required' => 'Selecciona o escribe un modelo de IA.',
            'projectId.integer' => 'El proyecto seleccionado no es válido.',
            'projectId.exists' => 'El proyecto seleccionado no existe o fue eliminado.',
        ]);

        if ($this->models !== [] && ! in_array($this->model, $this->models, true)) {
            $this->addError('model', 'El modelo seleccionado no está disponible. Actualiza el listado de modelos.');

            return;
        }

        $projectId = filled($this->projectId) ? (int) $this->projectId : null;
        $this->rememberModelSelection();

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
            $proposals = $this->generator->generateDailyLogs(
                $this->prompt,
                (int) Auth::id(),
                $projectId,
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

        $days = is_array($proposals['days'] ?? null) ? $proposals['days'] : [];
        $taskUpdates = is_array($proposals['task_updates'] ?? null) ? $proposals['task_updates'] : [];

        if ($days === []) {
            $this->failWith('La IA no devolvió días válidos para el seguimiento diario. Intenta describir mejor la solicitud.');

            return;
        }

        $this->dailyLogDays = array_values($days);
        $this->dailyLogTaskUpdates = array_values($taskUpdates);
        $this->hasDailyLogPreview = true;
    }

    private function resetTaskPreview(): void
    {
        $this->taskProposals = [];
        $this->hasTaskPreview = false;
    }

    private function resetDailyLogPreview(): void
    {
        $this->dailyLogDays = [];
        $this->dailyLogTaskUpdates = [];
        $this->hasDailyLogPreview = false;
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
        $this->resetDailyLogPreview();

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
