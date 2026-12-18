<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\AiException;
use App\Models\DailyLog;
use App\Models\DailyLogItem;
use App\Models\DeliveryAct;
use App\Models\ImprovementSuggestion;
use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
use App\Models\Task;
use App\Support\RecordVisibility;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class AiModuleGeneratorService
{
    private const DAILY_LOG_MAX_WORK_MINUTES = 8 * 60;

    private const DAILY_LOG_WORKDAY_START = 7 * 60;

    private const DAILY_LOG_WORKDAY_END = 17 * 60;

    private const DAILY_LOG_LUNCH_START = 12 * 60;

    private const DAILY_LOG_LUNCH_END = 14 * 60;

    private const DAILY_LOG_TIME_SLOT = 15;

    public const MODULE_PROJECTS = 'projects';

    public const MODULE_TASKS = 'tasks';

    public const MODULE_DAILY_LOGS = 'daily_logs';

    public const MODULE_MEETING_MINUTES = 'meeting_minutes';

    public const MODULE_DELIVERY_ACTS = 'delivery_acts';

    public const MODULE_REQUIREMENTS_SPECS = 'requirements_specs';

    public const MODULE_IMPROVEMENTS = 'improvements';

    /**
     * @var array<string, array{label: string, plural: string, requires_project: bool, allows_project: bool, hint: string}>
     */
    private const MODULES = [
        self::MODULE_PROJECTS => [
            'label' => 'Proyecto',
            'plural' => 'Proyectos',
            'requires_project' => false,
            'allows_project' => false,
            'hint' => 'Ej.: Crea un proyecto de tienda en línea con inicio el 5 de enero de 2027 y fin el 30 de marzo de 2027.',
        ],
        self::MODULE_TASKS => [
            'label' => 'Tarea',
            'plural' => 'Tareas',
            'requires_project' => true,
            'allows_project' => true,
            'hint' => 'Ej.: Genera las tareas del ERS del proyecto y agrega una tarea de pruebas con fecha límite el 20 de diciembre de 2026.',
        ],
        self::MODULE_DAILY_LOGS => [
            'label' => 'Seguimiento diario',
            'plural' => 'Seguimiento Diario',
            'requires_project' => false,
            'allows_project' => true,
            'hint' => 'Ej.: El lunes implementé el login de Cosecha y el de Seguimiento (7 h en total) y quedaron completadas; el martes rediseñé el banner y el footer (completadas), avancé la API del clima (en progreso) y tuve una reunión de 2 h con el área agronómica.',
        ],
        self::MODULE_MEETING_MINUTES => [
            'label' => 'Acta de reunión',
            'plural' => 'Actas de Reunión',
            'requires_project' => false,
            'allows_project' => true,
            'hint' => 'Ej.: Redacta el acta de una reunión de seguimiento del proyecto con asistentes, acuerdos y compromisos.',
        ],
        self::MODULE_DELIVERY_ACTS => [
            'label' => 'Acta de entrega',
            'plural' => 'Actas de Entrega',
            'requires_project' => true,
            'allows_project' => true,
            'hint' => 'Ej.: Crea un acta de entrega de la versión 1.0 con los entregables del módulo de inventario y los criterios de aceptación.',
        ],
        self::MODULE_REQUIREMENTS_SPECS => [
            'label' => 'Documento ERS',
            'plural' => 'Requisitos (ERS)',
            'requires_project' => true,
            'allows_project' => true,
            'hint' => 'Ej.: Genera un ERS completo para el sistema de gestión de inventario con alcance, roles, requisitos funcionales, no funcionales y reglas de negocio.',
        ],
        self::MODULE_IMPROVEMENTS => [
            'label' => 'Propuesta de mejora',
            'plural' => 'Mejoras',
            'requires_project' => true,
            'allows_project' => true,
            'hint' => 'Ej.: Propón una mejora para automatizar las notificaciones de tareas vencidas y describe el beneficio esperado.',
        ],
    ];

    public function __construct(protected AiClientService $aiClient) {}

    /**
     * @return array<string, array{label: string, plural: string, requires_project: bool, allows_project: bool, hint: string}>
     */
    public function modules(): array
    {
        return self::MODULES;
    }

    /**
     * @return array{label: string, plural: string, requires_project: bool, allows_project: bool, hint: string}
     */
    public function moduleMeta(string $module): array
    {
        if (! array_key_exists($module, self::MODULES)) {
            throw new AiException('El módulo seleccionado para IA no es válido.');
        }

        return self::MODULES[$module];
    }

    public function moduleLabel(string $module): string
    {
        return $this->moduleMeta($module)['label'];
    }

    public function requiresProject(string $module): bool
    {
        return $this->moduleMeta($module)['requires_project'];
    }

    public function allowsProject(string $module): bool
    {
        return $this->moduleMeta($module)['allows_project'];
    }

    /**
     * Generates and normalizes a module payload from the user prompt and context.
     *
     * @return array{data: array<string, mixed>, raw: string}
     *
     * @throws AiException
     */
    public function generate(
        string $module,
        string $prompt,
        ?int $projectId = null,
        string $contextText = '',
        ?string $model = null,
    ): array {
        $this->moduleMeta($module);

        $project = $projectId !== null ? Project::query()->find($projectId) : null;

        $systemPrompt = $this->moduleSystemPrompt($module, $project, $contextText);
        $userContent = 'Solicitud del usuario:'."\n".trim($prompt);

        if (trim($contextText) !== '') {
            $userContent .= "\n\nContexto de archivos adjuntos:"."\n".trim($contextText);
        }

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userContent],
        ];
        $response = $this->aiClient->chatJson(
            $messages,
            (string) ($model ?? ''),
            (float) config('ai.temperature', 0.2),
        );

        $payload = $this->unwrapModuleData($response['data']);
        $normalized = $this->normalize($module, $payload, $project?->id, false);

        if ($module === self::MODULE_REQUIREMENTS_SPECS && trim($contextText) !== '') {
            $repairPrompt = $this->requirementCoverageRepairPrompt($contextText, $normalized);

            if ($repairPrompt !== null) {
                $messages[] = ['role' => 'assistant', 'content' => $response['raw']];
                $messages[] = ['role' => 'user', 'content' => $repairPrompt];
                $response = $this->aiClient->chatJson(
                    $messages,
                    (string) ($model ?? ''),
                    (float) config('ai.temperature', 0.2),
                );
                $payload = $this->unwrapModuleData($response['data']);
                $normalized = $this->normalize($module, $payload, $project?->id, false);
                $repairPrompt = $this->requirementCoverageRepairPrompt($contextText, $normalized);

                if ($repairPrompt !== null) {
                    throw new AiException('La IA no pudo conservar todos los requisitos del documento adjunto. '.$repairPrompt);
                }
            }
        }

        return [
            'data' => $normalized,
            'raw' => $response['raw'],
        ];
    }

    /**
     * Generates multiple task proposals from a project, its selected ERS and optional user instructions.
     *
     * @return array<int, array{title: string, description: string, priority: string, status: string, dueDate: string, requirement_spec_id: ?int, requirement_type: ?string, requirement_code: ?string, requirement_name: ?string, source: string}>
     *
     * @throws AiException
     */
    public function generateTasks(
        Project $project,
        ?SoftwareRequirementSpec $requirementSpec,
        string $prompt,
        string $contextText = '',
        ?string $model = null,
    ): array {
        $systemPrompt = $this->taskBatchSystemPrompt($project, $requirementSpec);
        $promptText = trim($prompt);

        if ($promptText === '') {
            $promptText = $requirementSpec !== null
                ? 'Genera una tarea por cada requisito funcional y no funcional del ERS y las tareas adicionales necesarias para completar el proyecto.'
                : 'Genera las tareas necesarias para completar el proyecto.';
        }

        $userContent = 'Solicitud del usuario:'."\n".$promptText;
        $requirementRows = $this->requirementRows($requirementSpec);

        if ($requirementSpec !== null) {
            $functionalCount = count(array_filter(
                $requirementRows,
                static fn (array $row): bool => $row['type'] === Task::REQUIREMENT_TYPE_FUNCTIONAL,
            ));
            $nonFunctionalCount = count($requirementRows) - $functionalCount;

            $userContent .= "\n\nContexto del ERS seleccionado:\n".$this->requirementSpecContext($requirementSpec);
            $userContent .= "\n\nCobertura obligatoria: incluye una tarea para cada uno de los {$functionalCount} requisitos funcionales y {$nonFunctionalCount} requisitos no funcionales del ERS, además de las tareas adicionales que se requieran.";
        }

        if (trim($contextText) !== '') {
            $userContent .= "\n\nContexto de archivos adjuntos:\n".trim($contextText);
        }

        $response = $this->aiClient->chatJson(
            [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userContent],
            ],
            (string) ($model ?? ''),
            (float) config('ai.temperature', 0.2),
        );

        $rawTasks = $this->extractGeneratedTasks($response['data'] ?? []);
        $lookup = $this->requirementLookup($requirementSpec);
        $requirementProposals = [];
        $extraProposals = [];
        $seenExtraTitles = [];

        foreach ($rawTasks as $rawTask) {
            if (! is_array($rawTask)) {
                continue;
            }

            $proposal = $this->normalizeGeneratedTaskProposal($rawTask, $requirementSpec, $lookup);

            if ($proposal === null) {
                continue;
            }

            $requirementKey = $proposal['requirement_code'] !== null && $proposal['requirement_type'] !== null
                ? $proposal['requirement_type'].'|'.Str::upper((string) $proposal['requirement_code'])
                : null;

            if ($requirementKey !== null) {
                if (! isset($requirementProposals[$requirementKey])) {
                    $requirementProposals[$requirementKey] = $proposal;
                }

                continue;
            }

            $titleKey = mb_strtolower(trim($proposal['title']));

            if ($titleKey === '' || isset($seenExtraTitles[$titleKey])) {
                continue;
            }

            $seenExtraTitles[$titleKey] = true;
            $extraProposals[] = $proposal;
        }

        $proposals = [];

        if ($requirementSpec !== null) {
            foreach ($requirementRows as $row) {
                $key = $row['type'].'|'.Str::upper($row['code']);
                $proposals[] = $requirementProposals[$key]
                    ?? $this->buildRequirementTaskProposal($requirementSpec, $row);
            }
        }

        foreach ($extraProposals as $extraProposal) {
            $proposals[] = $extraProposal;
        }

        if ($proposals === []) {
            throw new AiException('La IA no devolvió tareas válidas. Intenta describir mejor la solicitud.');
        }

        return array_values($proposals);
    }

    /**
     * Creates all selected task proposals atomically for a project.
     *
     * @param  array<int, array<string, mixed>>  $proposals
     * @return array{count: int, codes: array<int, string>}
     *
     * @throws AiException
     */
    public function createTasks(array $proposals, int $projectId, int $userId): array
    {
        $project = $this->resolveProject($projectId, true);
        $normalized = [];

        foreach ($proposals as $proposal) {
            if (! is_array($proposal)) {
                continue;
            }

            if (array_key_exists('selected', $proposal) && ! (bool) $proposal['selected']) {
                continue;
            }

            $normalized[] = $this->normalizeTaskProposalForCreation($proposal, $project);
        }

        if ($normalized === []) {
            throw new AiException('Selecciona al menos una tarea para crear.');
        }

        return DB::transaction(function () use ($normalized, $project, $userId): array {
            $codes = [];

            foreach ($normalized as $data) {
                $task = Task::query()->create([
                    'project_id' => $project->id,
                    'requirement_spec_id' => $data['requirement_spec_id'],
                    'requirement_type' => $data['requirement_type'],
                    'requirement_code' => $data['requirement_code'],
                    'code' => $this->generateTaskCode($project),
                    'title' => $data['title'],
                    'description' => $data['description'] !== '' ? $data['description'] : null,
                    'priority' => $data['priority'],
                    'status' => $data['status'],
                    'due_date' => $data['dueDate'] !== '' ? $data['dueDate'] : null,
                    'created_by' => $userId,
                ]);

                $codes[] = (string) $task->code;
            }

            return [
                'count' => count($codes),
                'codes' => $codes,
            ];
        });
    }

    /**
     * Generates a multi-day daily log proposal from a narrative summary.
     *
     * @return array{days: array<int, array<string, mixed>>, task_updates: array<int, array<string, mixed>>}
     *
     * @throws AiException
     */
    public function generateDailyLogs(
        string $prompt,
        int $userId,
        ?int $projectId = null,
        string $contextText = '',
        ?string $model = null,
    ): array {
        $project = $projectId !== null
            ? RecordVisibility::apply(Project::query())->find($projectId)
            : null;

        if ($projectId !== null && $project === null) {
            throw new AiException('El proyecto seleccionado no existe o fue eliminado.');
        }

        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $tasks = RecordVisibility::apply(Task::query())
            ->with('project:id,code,name')
            ->orderBy('code')
            ->get(['id', 'project_id', 'code', 'title', 'description', 'priority', 'status']);

        $systemPrompt = $this->dailyLogsBatchSystemPrompt($project, $projects, $tasks);
        $promptText = trim($prompt);

        if ($promptText === '') {
            $promptText = 'Registra en el seguimiento diario las actividades descritas.';
        }

        $userContent = 'Resumen narrativo del usuario:'."\n".$promptText;

        if (trim($contextText) !== '') {
            $userContent .= "\n\nContexto de archivos adjuntos:\n".trim($contextText);
        }

        $response = $this->aiClient->chatJson(
            [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userContent],
            ],
            (string) ($model ?? ''),
            (float) config('ai.temperature', 0.2),
        );

        $payload = $this->unwrapModuleData($response['data']);

        $result = $this->normalizeDailyLogsBatch($payload, $userId, $projectId);
        $result = $this->expandBulkProjectTaskAssignments($result, $promptText, $projects, $tasks, $projectId);

        return $this->balanceAndScheduleDailyLogItems($result, $tasks);
    }

    /**
     * Applies selected daily log days and task status updates atomically.
     *
     * @param  array<int|string, mixed>  $days
     * @param  array<int|string, mixed>  $taskUpdates
     * @return array{created: int, updated: int, tasks_updated: int, dates: array<int, string>}
     *
     * @throws AiException
     */
    public function applyDailyLogs(array $days, array $taskUpdates, int $userId): array
    {
        $preparedDays = [];

        foreach ($days as $day) {
            if (! is_array($day) || ! $this->boolVal($day['selected'] ?? true)) {
                continue;
            }

            $isNonWorkingDay = $this->boolVal($day['isNonWorkingDay'] ?? $day['is_non_working_day'] ?? false);
            $items = [];

            if (! $isNonWorkingDay && is_array($day['items'] ?? null)) {
                foreach ($day['items'] as $item) {
                    if (! is_array($item) || ! $this->boolVal($item['selected'] ?? true)) {
                        continue;
                    }

                    $projectId = $item['project_id'] ?? null;
                    $taskId = $item['task_id'] ?? null;

                    if ($projectId === '' || $projectId === null) {
                        $projectId = null;
                    }

                    if ($taskId === '' || $taskId === null) {
                        $taskId = null;
                    }

                    $startTime = trim($this->str($item['start_time'] ?? ''));
                    $endTime = trim($this->str($item['end_time'] ?? ''));

                    $items[] = [
                        'project_id' => is_string($projectId) ? trim($projectId) : $projectId,
                        'task_id' => is_string($taskId) ? trim($taskId) : $taskId,
                        'start_time' => $startTime !== '' ? $startTime : null,
                        'end_time' => $endTime !== '' ? $endTime : null,
                        'minutes' => $item['minutes'] ?? 0,
                        'activity' => $this->str($item['activity'] ?? ''),
                    ];
                }
            }

            $preparedDays[] = [
                'date' => $this->str($day['date'] ?? $day['formDate'] ?? ''),
                'is_non_working_day' => $isNonWorkingDay,
                'non_working_reason' => $this->str($day['nonWorkingReason'] ?? $day['non_working_reason'] ?? ''),
                'yesterday_summary' => $this->str($day['yesterdaySummary'] ?? $day['yesterday_summary'] ?? ''),
                'today_plan' => $this->str($day['todayPlan'] ?? $day['today_plan'] ?? ''),
                'impediments' => $this->str($day['impediments'] ?? ''),
                'items' => $items,
            ];
        }

        if ($preparedDays === []) {
            throw new AiException('Selecciona al menos un día para registrar en el seguimiento diario.');
        }

        $validator = Validator::make(['days' => $preparedDays], [
            'days' => ['required', 'array', 'min:1', 'max:31'],
            'days.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'days.*.is_non_working_day' => ['boolean'],
            'days.*.non_working_reason' => ['nullable', 'string', 'max:180'],
            'days.*.yesterday_summary' => ['nullable', 'string', 'max:5000'],
            'days.*.today_plan' => ['nullable', 'string', 'max:5000'],
            'days.*.impediments' => ['nullable', 'string', 'max:5000'],
            'days.*.items' => ['present', 'array'],
            'days.*.items.*.project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'days.*.items.*.task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => RecordVisibility::apply($query)),
            ],
            'days.*.items.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.items.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.items.*.minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'days.*.items.*.activity' => ['required', 'string', 'max:1000'],
        ], [
            'days.required' => 'Selecciona al menos un día para registrar.',
            'days.max' => 'No se pueden registrar más de 31 días en una sola confirmación.',
            'days.*.date.required' => 'Cada día debe tener una fecha.',
            'days.*.date.date_format' => 'La fecha de un día no tiene un formato válido (YYYY-MM-DD).',
            'days.*.date.distinct' => 'No se puede repetir la misma fecha en dos días.',
            'days.*.non_working_reason.max' => 'El motivo del día no laborado no puede superar los 180 caracteres.',
            'days.*.yesterday_summary.max' => 'El resumen del día no puede superar los 5000 caracteres.',
            'days.*.today_plan.max' => 'El plan siguiente no puede superar los 5000 caracteres.',
            'days.*.impediments.max' => 'Los impedimentos no pueden superar los 5000 caracteres.',
            'days.*.items.*.project_id.exists' => 'El proyecto seleccionado en un bloque no existe o no está disponible.',
            'days.*.items.*.task_id.exists' => 'La tarea seleccionada en un bloque no existe o no está disponible.',
            'days.*.items.*.start_time.date_format' => 'La hora de inicio de un bloque no tiene un formato válido (HH:MM).',
            'days.*.items.*.end_time.date_format' => 'La hora fin de un bloque no tiene un formato válido (HH:MM).',
            'days.*.items.*.minutes.required' => 'Indica los minutos de cada bloque de actividad.',
            'days.*.items.*.minutes.integer' => 'Los minutos de un bloque deben ser un número entero.',
            'days.*.items.*.minutes.min' => 'Los minutos de un bloque no pueden ser negativos.',
            'days.*.items.*.minutes.max' => 'Los minutos de un bloque no pueden superar 1440.',
            'days.*.items.*.activity.required' => 'Describe la actividad de cada bloque.',
            'days.*.items.*.activity.max' => 'La actividad de un bloque no puede superar los 1000 caracteres.',
        ]);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($preparedDays): void {
            foreach ($preparedDays as $dayIndex => $day) {
                if ($day['is_non_working_day']) {
                    continue;
                }

                if ($day['items'] === []) {
                    $validator->errors()->add(
                        "days.{$dayIndex}.items",
                        'Agrega al menos un bloque de actividad para el día '.$day['date'].'.',
                    );

                    continue;
                }

                $totalMinutes = (int) array_sum(array_map(
                    static fn (array $item): int => max(0, (int) ($item['minutes'] ?? 0)),
                    $day['items'],
                ));

                if ($totalMinutes > self::DAILY_LOG_MAX_WORK_MINUTES) {
                    $validator->errors()->add(
                        "days.{$dayIndex}.items",
                        'Un día no puede superar las 8 horas trabajadas. La propuesta tiene '.$totalMinutes.' minutos.',
                    );
                }

                foreach ($day['items'] as $itemIndex => $item) {
                    if (
                        $item['start_time'] !== null
                        && $item['end_time'] !== null
                        && (string) $item['end_time'] < (string) $item['start_time']
                    ) {
                        $validator->errors()->add(
                            "days.{$dayIndex}.items.{$itemIndex}.end_time",
                            'La hora fin debe ser igual o posterior a la hora de inicio.',
                        );
                    }

                    if ($item['start_time'] !== null && (string) $item['start_time'] < '07:00') {
                        $validator->errors()->add(
                            "days.{$dayIndex}.items.{$itemIndex}.start_time",
                            'La hora de inicio no puede ser anterior a las 07:00.',
                        );
                    }

                    if ($item['end_time'] !== null && (string) $item['end_time'] > '17:00') {
                        $validator->errors()->add(
                            "days.{$dayIndex}.items.{$itemIndex}.end_time",
                            'La hora fin no puede ser posterior a las 17:00.',
                        );
                    }
                }
            }
        });

        if ($validator->fails()) {
            throw new AiException((string) $validator->errors()->first());
        }

        $taskProjectMap = [];

        foreach ($preparedDays as &$day) {
            foreach ($day['items'] as &$item) {
                if ($item['task_id'] === null) {
                    continue;
                }

                $taskId = (int) $item['task_id'];

                if (! array_key_exists($taskId, $taskProjectMap)) {
                    $taskProjectId = RecordVisibility::apply(Task::query())
                        ->whereKey($taskId)
                        ->value('project_id');
                    $taskProjectMap[$taskId] = $taskProjectId !== null ? (int) $taskProjectId : null;
                }

                if ($taskProjectMap[$taskId] !== null) {
                    $item['project_id'] = (string) $taskProjectMap[$taskId];
                }
            }
        }

        unset($day, $item);

        return DB::transaction(function () use ($preparedDays, $taskUpdates, $userId): array {
            $created = 0;
            $updated = 0;
            $tasksUpdated = 0;
            $dates = [];

            foreach ($preparedDays as $day) {
                $log = DailyLog::query()
                    ->where('user_id', $userId)
                    ->whereDate('date', $day['date'])
                    ->lockForUpdate()
                    ->first();

                $attributes = [
                    'date' => $day['date'],
                    'yesterday_summary' => $day['yesterday_summary'] !== '' ? $day['yesterday_summary'] : null,
                    'today_plan' => $day['today_plan'] !== '' ? $day['today_plan'] : null,
                    'impediments' => $day['impediments'] !== '' ? $day['impediments'] : null,
                    'is_non_working_day' => $day['is_non_working_day'],
                    'non_working_reason' => $day['is_non_working_day'] && $day['non_working_reason'] !== ''
                        ? $day['non_working_reason']
                        : null,
                ];

                if ($log !== null) {
                    $log->update($attributes);
                    $log->items()->delete();
                    $updated++;
                } else {
                    $log = DailyLog::query()->create([
                        ...$attributes,
                        'user_id' => $userId,
                    ]);
                    $created++;
                }

                $dates[] = $day['date'];

                if (! $day['is_non_working_day']) {
                    foreach ($day['items'] as $item) {
                        $log->items()->create([
                            'project_id' => $item['project_id'] !== null ? (int) $item['project_id'] : null,
                            'task_id' => $item['task_id'] !== null ? (int) $item['task_id'] : null,
                            'start_time' => $item['start_time'],
                            'end_time' => $item['end_time'],
                            'minutes' => (int) $item['minutes'],
                            'activity' => $item['activity'],
                        ]);
                    }
                }
            }

            foreach ($taskUpdates as $update) {
                if (! is_array($update) || ! $this->boolVal($update['selected'] ?? true)) {
                    continue;
                }

                $taskId = $update['task_id'] ?? null;

                if (! is_numeric($taskId)) {
                    throw new AiException('Una de las tareas propuestas para actualizar no es válida.');
                }

                $status = $this->normalizeDailyTaskStatusValue($update['status'] ?? '');

                if ($status === null) {
                    throw new AiException('El estado propuesto para una tarea no es válido.');
                }

                $task = RecordVisibility::apply(Task::query())
                    ->whereKey((int) $taskId)
                    ->lockForUpdate()
                    ->first();

                if ($task === null) {
                    throw new AiException('Una de las tareas propuestas ya no está disponible o fue eliminada.');
                }

                if ($task->status === $status) {
                    continue;
                }

                $task->update(['status' => $status]);
                $tasksUpdated++;
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'tasks_updated' => $tasksUpdated,
                'dates' => $dates,
            ];
        });
    }

    /**
     * Normalizes and validates raw AI data into the module form shape.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    public function normalize(string $module, array $raw, ?int $projectId = null, bool $requireProject = false): array
    {
        $this->moduleMeta($module);

        if ($requireProject && $this->requiresProject($module) && $projectId === null) {
            throw new AiException('Selecciona un proyecto asociado antes de continuar.');
        }

        return match ($module) {
            self::MODULE_PROJECTS => $this->normalizeProjects($raw),
            self::MODULE_TASKS => $this->normalizeTasks($raw, $projectId),
            self::MODULE_DAILY_LOGS => $this->normalizeDailyLogs($raw, $projectId),
            self::MODULE_MEETING_MINUTES => $this->normalizeMeetingMinutes($raw),
            self::MODULE_DELIVERY_ACTS => $this->normalizeDeliveryActs($raw),
            self::MODULE_REQUIREMENTS_SPECS => $this->normalizeRequirementsSpec($raw),
            self::MODULE_IMPROVEMENTS => $this->normalizeImprovements($raw),
        };
    }

    /**
     * Creates a module record from normalized AI data and returns safe metadata.
     *
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     *
     * @throws AiException
     */
    public function createRecord(
        string $module,
        array $data,
        ?int $projectId,
        int $userId,
        ?string $userName = null,
    ): array {
        $this->moduleMeta($module);

        $project = null;

        if ($module !== self::MODULE_PROJECTS) {
            if ($this->requiresProject($module)) {
                $project = $this->resolveProject($projectId, true);
            } elseif ($projectId !== null) {
                $project = $this->resolveProject($projectId, false);
            }
        }

        $normalized = $this->normalize($module, $data, $project?->id, $this->requiresProject($module));

        return match ($module) {
            self::MODULE_PROJECTS => $this->createProjectRecord($normalized, $userId),
            self::MODULE_TASKS => $this->createTaskRecord($normalized, $project, $userId),
            self::MODULE_DAILY_LOGS => $this->createDailyLogRecord($normalized, $project, $userId),
            self::MODULE_MEETING_MINUTES => $this->createMeetingMinuteRecord($normalized, $project, $userId),
            self::MODULE_DELIVERY_ACTS => $this->createDeliveryActRecord($normalized, $project, $userId, $userName),
            self::MODULE_REQUIREMENTS_SPECS => $this->createRequirementSpecRecord($normalized, $project, $userId, $userName),
            self::MODULE_IMPROVEMENTS => $this->createImprovementRecord($normalized, $project, $userId),
        };
    }

    /**
     * Builds a compact preview for a normalized module payload.
     *
     * @param  array<string, mixed>  $data
     * @return array{title: string, lines: array<int, array{label: string, value: string}>}
     */
    public function preview(string $module, array $data): array
    {
        return match ($module) {
            self::MODULE_PROJECTS => [
                'title' => $this->textOrDash($this->str($data['name'] ?? '')),
                'lines' => [
                    ['label' => 'Código', 'value' => $this->textOrDash($this->str($data['code'] ?? ''))],
                    ['label' => 'Estado', 'value' => Project::statuses()[$this->str($data['status'] ?? '')] ?? $this->textOrDash($this->str($data['status'] ?? ''))],
                    ['label' => 'Inicio', 'value' => $this->textOrDash($this->str($data['start_date'] ?? ''))],
                    ['label' => 'Fin', 'value' => $this->textOrDash($this->str($data['end_date'] ?? ''))],
                    ['label' => 'Descripción', 'value' => $this->limitText($this->str($data['description'] ?? ''), 240)],
                ],
            ],
            self::MODULE_TASKS => [
                'title' => $this->textOrDash($this->str($data['title'] ?? '')),
                'lines' => [
                    ['label' => 'Código', 'value' => $this->str($data['code'] ?? '') !== '' ? $this->str($data['code'] ?? '') : 'Se generará automáticamente'],
                    ['label' => 'Prioridad', 'value' => Task::priorities()[$this->str($data['priority'] ?? '')] ?? $this->textOrDash($this->str($data['priority'] ?? ''))],
                    ['label' => 'Estado', 'value' => Task::statuses()[$this->str($data['status'] ?? '')] ?? $this->textOrDash($this->str($data['status'] ?? ''))],
                    ['label' => 'Fecha límite', 'value' => $this->textOrDash($this->str($data['dueDate'] ?? ''))],
                    ['label' => 'Descripción', 'value' => $this->limitText($this->str($data['description'] ?? ''), 240)],
                ],
            ],
            self::MODULE_DAILY_LOGS => $this->previewDailyLog($data),
            self::MODULE_MEETING_MINUTES => [
                'title' => $this->textOrDash($this->str($data['title'] ?? '')),
                'lines' => [
                    ['label' => 'Fecha', 'value' => $this->textOrDash($this->str($data['meetingDate'] ?? ''))],
                    ['label' => 'Hora', 'value' => trim(($this->str($data['startTime'] ?? '') ?: '—').($this->str($data['endTime'] ?? '') !== '' ? ' - '.$this->str($data['endTime'] ?? '') : ''))],
                    ['label' => 'Asistentes', 'value' => $this->limitText(implode(', ', array_filter(array_map(fn (array $row): string => $this->str($row['name'] ?? ''), (array) ($data['attendees'] ?? [])))), 200)],
                    ['label' => 'Compromisos', 'value' => (string) count((array) ($data['actionItems'] ?? []))],
                    ['label' => 'Agenda', 'value' => $this->limitText($this->str($data['agenda'] ?? ''), 220)],
                    ['label' => 'Acuerdos', 'value' => $this->limitText($this->str($data['agreements'] ?? ''), 220)],
                ],
            ],
            self::MODULE_DELIVERY_ACTS => [
                'title' => $this->textOrDash($this->str($data['title'] ?? '')),
                'lines' => [
                    ['label' => 'Fecha', 'value' => $this->textOrDash($this->str($data['deliveryDate'] ?? ''))],
                    ['label' => 'Versión / hito', 'value' => $this->textOrDash($this->str($data['versionOrMilestone'] ?? ''))],
                    ['label' => 'Estado', 'value' => DeliveryAct::statuses()[$this->str($data['status'] ?? '')] ?? $this->textOrDash($this->str($data['status'] ?? ''))],
                    ['label' => 'Entregables', 'value' => $this->limitText(implode(', ', array_filter(array_map(fn (array $row): string => $this->str($row['name'] ?? ''), (array) ($data['deliverables'] ?? [])))), 240)],
                    ['label' => 'Criterios de aceptación', 'value' => $this->limitText($this->str($data['acceptanceCriteria'] ?? ''), 240)],
                ],
            ],
            self::MODULE_REQUIREMENTS_SPECS => [
                'title' => $this->textOrDash($this->str($data['title'] ?? '')),
                'lines' => [
                    ['label' => 'Versión', 'value' => $this->textOrDash($this->str($data['version'] ?? ''))],
                    ['label' => 'Plataforma', 'value' => $this->textOrDash($this->str($data['targetPlatform'] ?? ''))],
                    ['label' => 'Requisitos funcionales', 'value' => (string) count((array) ($data['functionalRequirements'] ?? []))],
                    ['label' => 'Requisitos no funcionales', 'value' => (string) count((array) ($data['nonFunctionalRequirements'] ?? []))],
                    ['label' => 'Reglas de negocio', 'value' => (string) count((array) ($data['businessRules'] ?? []))],
                    ['label' => 'Módulos de alcance', 'value' => (string) count((array) ($data['scopeModules'] ?? []))],
                    ['label' => 'Roles', 'value' => (string) count((array) ($data['userRoles'] ?? []))],
                    ['label' => 'Propósito', 'value' => $this->limitText($this->str($data['systemPurpose'] ?? ''), 220)],
                ],
            ],
            self::MODULE_IMPROVEMENTS => [
                'title' => $this->textOrDash($this->str($data['title'] ?? '')),
                'lines' => [
                    ['label' => 'Prioridad', 'value' => ImprovementSuggestion::priorities()[$this->str($data['priority'] ?? '')] ?? $this->textOrDash($this->str($data['priority'] ?? ''))],
                    ['label' => 'Descripción', 'value' => $this->limitText($this->str($data['description'] ?? ''), 260)],
                    ['label' => 'Beneficio esperado', 'value' => $this->limitText($this->str($data['expectedBenefit'] ?? ''), 220)],
                ],
            ],
            default => ['title' => 'Vista previa', 'lines' => []],
        };
    }

    /**
     * System prompt used by the global floating assistant (multi-module JSON wrapper).
     */
    public function chatSystemPrompt(?Project $project = null, string $contextText = ''): string
    {
        $schemas = '';

        foreach (self::MODULES as $key => $meta) {
            $schemas .= '### '.$key.' — '.$meta['label']."\n".$this->schemaFor($key)."\n\n";
        }

        $today = Carbon::today()->toDateString();
        $projectContext = $this->projectContextLine($project);
        $sourceRules = $this->requirementsSourceRules($contextText);

        return <<<PROMPT
Eres un asistente experto del sistema interno de gestión y seguimiento de proyectos. Tu tarea principal es interpretar la solicitud del usuario y proponer los datos completos para crear UN registro en uno de los módulos del sistema.

Fecha actual: {$today}.
{$projectContext}

Responde SIEMPRE con un único objeto JSON válido, sin texto adicional fuera del JSON y sin bloques markdown, con esta estructura exacta:
{
  "reply": "Mensaje breve y claro en español para el usuario",
  "module": "projects|tasks|daily_logs|meeting_minutes|delivery_acts|requirements_specs|improvements|null",
  "summary": "Resumen corto de lo que se propone guardar",
  "data": { ...objeto con el esquema del módulo elegido... }
}

Reglas obligatorias:
- Si la solicitud permite crear un registro, elige el módulo más adecuado y devuelve "data" con el esquema exacto de ese módulo.
- Si falta información esencial o la solicitud no corresponde a crear un registro, usa "module": null, "data": null y explica brevemente en "reply" qué información falta o cómo puedes ayudar.
- No inventes IDs de proyectos, tareas ni usuarios. El sistema asigna automáticamente el proyecto seleccionado, los códigos y los campos internos.
- Usa valores en español para los textos. Las fechas deben ir en formato YYYY-MM-DD y las horas en HH:MM (24 horas).
- Respeta los valores permitidos de cada campo (estados, prioridades, colores).
- Si el usuario adjunta contexto de archivos, básate en ese contenido para completar los datos.
- Para requirements_specs sin documento fuente, genera un documento ERS completo y coherente con al menos 5 requisitos funcionales, 3 requisitos no funcionales, 3 reglas de negocio, roles, módulos de alcance y estados del ciclo de vida.
- Para daily_logs, si no es día no laborado, incluye al menos un bloque de actividad con horas válidas y minutos coherentes.
- No añadas comentarios, explicaciones ni texto antes o después del JSON.
{$sourceRules}

Esquemas de "data" según el módulo:
{$schemas}
PROMPT;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function unwrapModuleData(array $payload): array
    {
        if (isset($payload['data']) && is_array($payload['data']) && $this->isAssociative($payload['data'])) {
            return $payload['data'];
        }

        if (isset($payload['result']) && is_array($payload['result']) && $this->isAssociative($payload['result'])) {
            return $payload['result'];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isAssociative(array $payload): bool
    {
        if ($payload === []) {
            return true;
        }

        return array_keys($payload) !== range(0, count($payload) - 1);
    }

    private function moduleSystemPrompt(string $module, ?Project $project, string $contextText): string
    {
        $meta = $this->moduleMeta($module);
        $schema = $this->schemaFor($module);
        $today = Carbon::today()->toDateString();
        $projectContext = $this->projectContextLine($project);
        $sourceRules = $this->requirementsSourceRules($contextText);

        return <<<PROMPT
Eres un asistente experto del sistema interno de gestión y seguimiento de proyectos. Debes generar los datos para crear un registro del módulo "{$meta['label']}" ({$module}).

Fecha actual: {$today}.
{$projectContext}

Devuelve ÚNICAMENTE un objeto JSON válido con el esquema exacto que se muestra abajo. No uses bloques markdown, no agregues texto antes ni después, no incluyas campos extra.

Esquema JSON exacto:
{$schema}

Reglas:
- Usa valores en español para los textos.
- Las fechas deben estar en formato YYYY-MM-DD y las horas en HH:MM (24 horas).
- Respeta los valores permitidos de estados, prioridades y colores.
- No inventes project_id, task_id, user_id ni códigos internos; el sistema los asigna o los completa.
- Si recibes contexto de archivos adjuntos, úsalo como fuente principal de información.
- Los campos marcados como opcionales pueden ser null o una cadena vacía si no aplica.
- Para requirements_specs sin documento fuente, genera un ERS completo y coherente con al menos 5 requisitos funcionales, 3 requisitos no funcionales, 3 reglas de negocio, roles, módulos de alcance y estados del ciclo de vida.
- Para daily_logs, si no es día no laborado, incluye al menos un bloque de actividad con horas válidas y minutos coherentes.
{$sourceRules}
PROMPT;
    }

    private function projectContextLine(?Project $project): string
    {
        if ($project === null) {
            return 'No hay un proyecto seleccionado; no incluyas project_id en el JSON.';
        }

        $description = trim((string) ($project->description ?? ''));
        $descriptionLine = $description !== '' ? ' Descripción: '.Str::limit($description, 300) : '';

        return "Proyecto asociado: {$project->code} — {$project->name}.{$descriptionLine}";
    }

    private function requirementsSourceRules(string $contextText): string
    {
        if (trim($contextText) === '') {
            return '';
        }

        $sourceCodes = $this->sourceRequirementCodes($contextText);
        $functionalCount = count($sourceCodes['functional']);
        $nonFunctionalCount = count($sourceCodes['non_functional']);
        $coverage = '';

        if ($functionalCount > 0 || $nonFunctionalCount > 0) {
            $coverage = sprintf(
                "- El archivo contiene %d requisitos funcionales y %d requisitos no funcionales identificables. Conserva exactamente la misma cantidad.\n",
                $functionalCount,
                $nonFunctionalCount,
            );

            if ($functionalCount > 0) {
                $coverage .= '- Códigos RF detectados: '.implode(', ', $sourceCodes['functional']).".\n";
            }

            if ($nonFunctionalCount > 0) {
                $coverage .= '- Códigos RNF detectados: '.implode(', ', $sourceCodes['non_functional']).".\n";
            }
        }

        return <<<PROMPT

INSTRUCCIONES PARA DOCUMENTOS ERS ADJUNTOS:
- Si el archivo adjunto contiene un ERS o una lista existente de requisitos, actúa como transcriptor y no como redactor.
- Conserva todos los requisitos existentes, su orden, códigos, nombres, descripciones y prioridades. No resumas, combines, inventes, mejores ni omitas requisitos.
- Cada RF y RNF del documento debe aparecer como una fila independiente. Si el documento tiene 30 requisitos, el JSON debe contener los 30.
- Conserva también literalmente los textos disponibles en las demás secciones. Si un dato no aparece en la fuente, usa null o una cadena vacía; no lo inventes.
{$coverage}
PROMPT;
    }

    public function requirementCoverageRepairPrompt(string $contextText, array $data): ?string
    {
        $sourceCodes = $this->sourceRequirementCodes($contextText);
        $generatedCodes = $this->generatedRequirementCodes($data);
        $missingFunctional = $this->missingRequirementCodes($sourceCodes['functional'], $generatedCodes['functional']);
        $missingNonFunctional = $this->missingRequirementCodes($sourceCodes['non_functional'], $generatedCodes['non_functional']);
        $missing = [...$missingFunctional, ...$missingNonFunctional];
        $unexpectedFunctional = $sourceCodes['functional'] === []
            ? []
            : $this->missingRequirementCodes($generatedCodes['functional'], $sourceCodes['functional']);
        $unexpectedNonFunctional = $sourceCodes['non_functional'] === []
            ? []
            : $this->missingRequirementCodes($generatedCodes['non_functional'], $sourceCodes['non_functional']);
        $unexpected = [...$unexpectedFunctional, ...$unexpectedNonFunctional];

        if ($missing === [] && $unexpected === []) {
            return null;
        }

        $problems = [];

        if ($missing !== []) {
            $preview = array_slice($missing, 0, 50);
            $remaining = count($missing) - count($preview);
            $suffix = $remaining > 0 ? ' y '.$remaining.' más' : '';
            $problems[] = 'omitió '.count($missing).' requisito(s): '.implode(', ', $preview).$suffix;
        }

        if ($unexpected !== []) {
            $preview = array_slice($unexpected, 0, 50);
            $remaining = count($unexpected) - count($preview);
            $suffix = $remaining > 0 ? ' y '.$remaining.' más' : '';
            $problems[] = 'incluyó '.count($unexpected).' código(s) que no existen en la fuente: '.implode(', ', $preview).$suffix;
        }

        return 'La respuesta anterior '.implode(' y ', $problems).'. Relee la fuente completa y devuelve nuevamente el JSON completo del ERS, '
            .'incluyendo todos los requisitos originales en el mismo orden y sin resumirlos, reemplazarlos ni fusionarlos. '
            .'No devuelvas una lista parcial ni repitas solo los requisitos faltantes.';
    }

    /**
     * @return array{functional: array<int, string>, non_functional: array<int, string>}
     */
    private function sourceRequirementCodes(string $contextText): array
    {
        $matches = [];
        preg_match_all(
            '/(?<![A-Z0-9])(?<prefix>RNF|RF)\s*[-_.]?\s*(?<number>\d+(?:\s*[-_.]\s*\d+)*)(?![A-Z0-9])/iu',
            $contextText,
            $matches,
            PREG_SET_ORDER,
        );

        $codes = ['functional' => [], 'non_functional' => []];
        $seen = [];

        foreach ($matches as $match) {
            $prefix = Str::upper((string) ($match['prefix'] ?? ''));
            $number = preg_replace('/\s+/', '', (string) ($match['number'] ?? '')) ?? '';
            $code = $prefix.'-'.$number;
            $canonical = $this->canonicalRequirementCode($code);

            if ($canonical === '' || isset($seen[$canonical])) {
                continue;
            }

            $seen[$canonical] = true;
            $type = $prefix === 'RNF' ? 'non_functional' : 'functional';
            $codes[$type][] = $code;
        }

        return $codes;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{functional: array<int, string>, non_functional: array<int, string>}
     */
    private function generatedRequirementCodes(array $data): array
    {
        $functional = $data['functionalRequirements'] ?? $data['functional_requirements'] ?? [];
        $nonFunctional = $data['nonFunctionalRequirements'] ?? $data['non_functional_requirements'] ?? [];

        return [
            'functional' => $this->requirementCodesFromRows($functional),
            'non_functional' => $this->requirementCodesFromRows($nonFunctional),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function requirementCodesFromRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $codes = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $code = $this->str($row['code'] ?? '');

            if ($code !== '') {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * @param  array<int, string>  $expected
     * @param  array<int, string>  $generated
     * @return array<int, string>
     */
    private function missingRequirementCodes(array $expected, array $generated): array
    {
        $available = [];

        foreach ($generated as $code) {
            $canonical = $this->canonicalRequirementCode($code);

            if ($canonical !== '') {
                $available[$canonical] = true;
            }
        }

        $missing = [];

        foreach ($expected as $code) {
            $canonical = $this->canonicalRequirementCode($code);

            if ($canonical !== '' && ! isset($available[$canonical])) {
                $missing[] = $code;
            }
        }

        return $missing;
    }

    private function canonicalRequirementCode(string $code): string
    {
        $code = Str::upper(trim($code));

        if (preg_match('/^(RNF|RF)[^0-9]*(\d+(?:[^0-9]+\d+)*)$/', $code, $matches) !== 1) {
            return '';
        }

        $parts = preg_split('/\D+/', (string) $matches[2]);

        if (! is_array($parts) || $parts === []) {
            return '';
        }

        $normalizedNumber = implode(
            '.',
            array_map(static fn (string $part): string => (string) ((int) $part), $parts),
        );

        return $matches[1].$normalizedNumber;
    }

    private function schemaFor(string $module): string
    {
        return match ($module) {
            self::MODULE_PROJECTS => <<<'JSON'
{
  "code": "PRY-001",
  "name": "Nombre del proyecto",
  "description": "Descripción del alcance del proyecto o null",
  "status": "active",
  "start_date": "2026-12-16",
  "end_date": "2027-03-31",
  "color": "#2563eb"
}
Valores permitidos: status = active | paused | completed. color = #2563eb | #0891b2 | #059669 | #d97706 | #dc2626 | #db2777 | #7c3aed | #475569.
JSON,
            self::MODULE_TASKS => <<<'JSON'
{
  "code": "",
  "title": "Título breve de la tarea",
  "description": "Descripción detallada de la tarea o null",
  "priority": "medium",
  "status": "pending",
  "due_date": "2026-12-20"
}
Valores permitidos: priority = low | medium | high. status = pending | in_progress | done. Deja "code" como cadena vacía para que el sistema lo genere.
JSON,
            self::MODULE_DAILY_LOGS => <<<'JSON'
{
  "date": "2026-12-16",
  "is_non_working_day": false,
  "non_working_reason": null,
  "yesterday_summary": "Resumen de las actividades de ayer o null",
  "today_plan": "Plan de trabajo para hoy o null",
  "impediments": "Impedimentos o null",
  "items": [
    {
      "start_time": "08:00",
      "end_time": "09:30",
      "minutes": 90,
      "activity": "Descripción de la actividad realizada"
    }
  ]
}
Los minutos deben ser coherentes con la hora de inicio y fin. Si is_non_working_day es true, items puede ser un arreglo vacío.
JSON,
            self::MODULE_MEETING_MINUTES => <<<'JSON'
{
  "title": "Título de la reunión",
  "meeting_date": "2026-12-16",
  "start_time": "09:00",
  "end_time": "10:00",
  "location_or_link": "Sala de juntas o enlace virtual",
  "attendees": [
    {"name": "Nombre del asistente", "role": "Rol o área"}
  ],
  "agenda": "Temas tratados en la reunión",
  "notes": "Notas y desarrollo de la reunión",
  "agreements": "Acuerdos alcanzados",
  "action_items": [
    {
      "description": "Compromiso acordado",
      "responsible": "Responsable",
      "due_date": "2026-12-20"
    }
  ]
}
JSON,
            self::MODULE_DELIVERY_ACTS => <<<'JSON'
{
  "title": "Título del acta de entrega",
  "delivery_date": "2026-12-16",
  "version_or_milestone": "V.1.0",
  "status": "delivered",
  "delivered_by": "Nombre de quien entrega",
  "received_by": "Nombre de quien recibe",
  "summary": "Resumen de la entrega",
  "deliverables": [
    {"name": "Nombre del entregable", "type": "Tipo o categoría", "notes": "Observaciones"}
  ],
  "acceptance_criteria": "Criterios de aceptación de la entrega",
  "observations": "Observaciones generales"
}
Valores permitidos: status = draft | delivered | accepted.
JSON,
            self::MODULE_REQUIREMENTS_SPECS => <<<'JSON'
{
  "title": "Especificación de Requisitos de Software",
  "subtitle": "Subtítulo del documento",
  "version": "V.1.0",
  "issue_date": "2026-12-16",
  "organization": "Nombre de la organización",
  "responsible_area": "Área responsable",
  "source_document_label": "Documento fuente o null",
  "project_team": "Equipo del proyecto",
  "author_name": "Autor del documento",
  "target_platform": "Plataforma objetivo",
  "introduction_background": "Antecedentes e introducción",
  "system_purpose": "Propósito del sistema",
  "specific_objectives": ["Objetivo específico 1", "Objetivo específico 2"],
  "scope_summary": "Resumen del alcance",
  "scope_modules": [
    {"module": "Nombre del módulo", "scope_description": "Descripción del alcance"}
  ],
  "exclusions": ["Exclusión 1"],
  "architecture_description": "Descripción de la arquitectura",
  "lifecycle_states": [
    {"state": "Estado", "responsible": "Responsable", "description": "Descripción del estado"}
  ],
  "general_functions": ["Función general 1"],
  "user_roles": [
    {"role_name": "Rol", "scope_route": "Ruta o alcance", "responsibilities": "Responsabilidades"}
  ],
  "functional_requirements": [
    {"code": "RF-01", "name": "Nombre", "description": "Descripción", "priority": "Alta"}
  ],
  "non_functional_requirements": [
    {"code": "RNF-01", "name": "Nombre", "description": "Descripción", "priority": "Media"}
  ],
  "business_rules": [
    {"code": "RN-01", "name": "Nombre", "definition": "Definición de la regla"}
  ],
  "technical_annex_entities": [
    {"entity": "Entidad", "attributes": "Atributos", "function": "Función"}
  ]
}
Valores permitidos para priority: Alta | Media | Baja. Si no existe un documento fuente, incluye al menos 5 functional_requirements, 3 non_functional_requirements, 3 business_rules, user_roles, scope_modules y lifecycle_states. Si existe un documento fuente, transcribe todos y cada uno de sus requisitos, sin resumirlos ni limitarlos a los mínimos.
JSON,
            self::MODULE_IMPROVEMENTS => <<<'JSON'
{
  "title": "Título de la propuesta de mejora",
  "priority": "medium",
  "description": "Descripción del problema actual y la propuesta de mejora",
  "expected_benefit": "Beneficio esperado de la mejora",
  "admin_notes": null
}
Valores permitidos: priority = low | medium | high.
JSON,
            default => '{}',
        };
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeProjects(array $raw): array
    {
        $code = $this->normalizeProjectCode($this->str($raw['code'] ?? ''));
        $status = strtolower($this->str($raw['status'] ?? Project::STATUS_ACTIVE));

        $status = match ($status) {
            'activo', 'active' => Project::STATUS_ACTIVE,
            'pausado', 'paused' => Project::STATUS_PAUSED,
            'completado', 'completed', 'finalizado' => Project::STATUS_COMPLETED,
            default => Project::STATUS_ACTIVE,
        };

        $color = strtolower($this->str($raw['color'] ?? ''));
        $allowedColors = array_map('strtolower', array_keys(Project::colors()));

        if (! in_array($color, $allowedColors, true)) {
            $color = Project::DEFAULT_COLOR;
        }

        $data = [
            'code' => $code,
            'name' => $this->str($raw['name'] ?? ''),
            'description' => $this->str($raw['description'] ?? ''),
            'status' => $status,
            'start_date' => $this->dateVal($raw['start_date'] ?? $raw['startDate'] ?? null),
            'end_date' => $this->dateVal($raw['end_date'] ?? $raw['endDate'] ?? null),
            'color' => $color,
        ];

        $this->validateOrFail($data, [
            'code' => ['required', 'string', 'max:15', Rule::unique('projects', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', Rule::in(array_keys(Project::statuses()))],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'color' => ['nullable', 'string', Rule::in(array_keys(Project::colors()))],
        ], [
            'code.required' => 'El código del proyecto es obligatorio.',
            'code.max' => 'El código del proyecto no puede superar los 15 caracteres.',
            'code.unique' => 'Ya existe un proyecto con ese código.',
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'name.max' => 'El nombre del proyecto no puede superar los 150 caracteres.',
            'description.max' => 'La descripción no puede superar los 2000 caracteres.',
            'status.required' => 'El estado del proyecto es obligatorio.',
            'status.in' => 'El estado del proyecto no es válido.',
            'start_date.date_format' => 'La fecha de inicio no tiene un formato válido.',
            'end_date.date_format' => 'La fecha fin no tiene un formato válido.',
            'end_date.after_or_equal' => 'La fecha fin debe ser igual o posterior a la fecha de inicio.',
            'color.in' => 'El color del proyecto no es válido.',
        ]);

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'],
            'status' => $data['status'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'color' => $data['color'],
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeTasks(array $raw, ?int $projectId): array
    {
        $priority = $this->normalizeLowMediumHigh($this->str($raw['priority'] ?? ''), Task::PRIORITY_MEDIUM);
        $statusRaw = strtolower($this->str($raw['status'] ?? Task::STATUS_PENDING));

        $status = match ($statusRaw) {
            'pendiente', 'pending' => Task::STATUS_PENDING,
            'en progreso', 'en_progreso', 'in_progress', 'in-progress', 'progress' => Task::STATUS_IN_PROGRESS,
            'en revisión', 'en_revision', 'revisión', 'revision', 'review' => Task::STATUS_IN_PROGRESS,
            'completada', 'completado', 'done', 'completed' => Task::STATUS_DONE,
            default => Task::STATUS_PENDING,
        };

        $code = $this->resolveTaskCode($this->str($raw['code'] ?? ''), $projectId);

        $data = [
            'code' => $code,
            'title' => $this->str($raw['title'] ?? ''),
            'description' => $this->str($raw['description'] ?? ''),
            'priority' => $priority,
            'status' => $status,
            'dueDate' => $this->dateVal($raw['due_date'] ?? $raw['dueDate'] ?? null),
        ];

        $rules = [
            'code' => [
                'nullable',
                'string',
                'max:25',
                Rule::unique('tasks', 'code')->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', 'string', Rule::in(array_keys(Task::priorities()))],
            'status' => ['required', 'string', Rule::in(array_keys(Task::statuses()))],
            'dueDate' => ['nullable', 'date_format:Y-m-d'],
        ];

        $this->validateOrFail($data, $rules, [
            'code.max' => 'El código de la tarea no puede superar los 25 caracteres.',
            'code.unique' => 'Ya existe una tarea con ese código.',
            'title.required' => 'El título de la tarea es obligatorio.',
            'title.max' => 'El título de la tarea no puede superar los 180 caracteres.',
            'description.max' => 'La descripción de la tarea no puede superar los 5000 caracteres.',
            'priority.in' => 'La prioridad de la tarea no es válida.',
            'status.in' => 'El estado de la tarea no es válido.',
            'dueDate.date_format' => 'La fecha límite no tiene un formato válido.',
        ]);

        return [
            'code' => $data['code'] ?? '',
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'status' => $data['status'],
            'dueDate' => $data['dueDate'] ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeDailyLogs(array $raw, ?int $projectId): array
    {
        $date = $this->dateVal($raw['date'] ?? $raw['formDate'] ?? $raw['form_date'] ?? null) ?? Carbon::today()->toDateString();
        $isNonWorkingDay = $this->boolVal($raw['is_non_working_day'] ?? $raw['isNonWorkingDay'] ?? false);
        $itemsRaw = $raw['items'] ?? [];
        $items = [];

        if (! $isNonWorkingDay && is_array($itemsRaw)) {
            foreach ($itemsRaw as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $activity = $this->str($row['activity'] ?? '');

                if ($activity === '' && $this->str($row['start_time'] ?? '') === '' && $this->str($row['end_time'] ?? '') === '' && ! is_numeric($row['minutes'] ?? null)) {
                    continue;
                }

                $start = $this->timeVal($row['start_time'] ?? $row['startTime'] ?? null);
                $end = $this->timeVal($row['end_time'] ?? $row['endTime'] ?? null);
                $computed = DailyLogItem::calculateMinutes($start, $end);
                $minutes = $computed ?? max(0, min(1440, (int) ($row['minutes'] ?? 0)));

                $items[] = [
                    'project_id' => $projectId !== null ? (string) $projectId : null,
                    'task_id' => null,
                    'start_time' => $start,
                    'end_time' => $end,
                    'minutes' => $minutes,
                    'activity' => $activity,
                    'manual_minutes' => $computed === null,
                ];
            }
        }

        $data = [
            'formDate' => $date,
            'isNonWorkingDay' => $isNonWorkingDay,
            'nonWorkingReason' => $this->str($raw['non_working_reason'] ?? $raw['nonWorkingReason'] ?? ''),
            'yesterdaySummary' => $this->str($raw['yesterday_summary'] ?? $raw['yesterdaySummary'] ?? ''),
            'todayPlan' => $this->str($raw['today_plan'] ?? $raw['todayPlan'] ?? ''),
            'impediments' => $this->str($raw['impediments'] ?? ''),
            'items' => $items,
        ];

        $rules = [
            'formDate' => ['required', 'date_format:Y-m-d'],
            'nonWorkingReason' => ['nullable', 'string', 'max:180'],
            'yesterdaySummary' => ['nullable', 'string', 'max:5000'],
            'todayPlan' => ['nullable', 'string', 'max:5000'],
            'impediments' => ['nullable', 'string', 'max:5000'],
        ];

        $messages = [
            'formDate.required' => 'La fecha del registro diario es obligatoria.',
            'formDate.date_format' => 'La fecha del registro diario no tiene un formato válido.',
            'nonWorkingReason.max' => 'El motivo del día no laborado no puede superar los 180 caracteres.',
            'yesterdaySummary.max' => 'El resumen de ayer no puede superar los 5000 caracteres.',
            'todayPlan.max' => 'El plan de hoy no puede superar los 5000 caracteres.',
            'impediments.max' => 'Los impedimentos no pueden superar los 5000 caracteres.',
            'items.required' => 'La IA no generó bloques de actividad para el registro diario.',
            'items.min' => 'La IA no generó bloques de actividad para el registro diario.',
            'items.*.activity.required' => 'Cada bloque de actividad debe tener una descripción.',
            'items.*.activity.max' => 'La actividad no puede superar los 1000 caracteres.',
            'items.*.minutes.required' => 'Cada bloque de actividad debe tener minutos.',
            'items.*.minutes.integer' => 'Los minutos del bloque deben ser un número entero.',
            'items.*.minutes.max' => 'Los minutos de un bloque no pueden superar 1440.',
            'items.*.start_time.date_format' => 'La hora de inicio del bloque no tiene un formato válido.',
            'items.*.end_time.date_format' => 'La hora fin del bloque no tiene un formato válido.',
        ];

        if (! $isNonWorkingDay) {
            $rules['items'] = ['required', 'array', 'min:1'];
            $rules['items.*.activity'] = ['required', 'string', 'max:1000'];
            $rules['items.*.minutes'] = ['required', 'integer', 'min:0', 'max:1440'];
            $rules['items.*.start_time'] = ['nullable', 'date_format:H:i'];
            $rules['items.*.end_time'] = ['nullable', 'date_format:H:i'];
            $rules['items.*.project_id'] = ['nullable', 'integer', Rule::exists('projects', 'id')->whereNull('deleted_at')];
        }

        $this->validateOrFail($data, $rules, $messages);

        if (! $isNonWorkingDay) {
            foreach ($items as $item) {
                if (
                    filled($item['start_time'] ?? null)
                    && filled($item['end_time'] ?? null)
                    && (string) $item['end_time'] < (string) $item['start_time']
                ) {
                    throw new AiException('La IA generó un bloque de actividad con la hora fin anterior a la hora de inicio.');
                }
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{days: array<int, array<string, mixed>>, task_updates: array<int, array<string, mixed>>}
     *
     * @throws AiException
     */
    private function normalizeDailyLogsBatch(array $raw, int $userId, ?int $projectId): array
    {
        $projects = RecordVisibility::apply(Project::query())
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $tasks = RecordVisibility::apply(Task::query())
            ->with('project:id,code,name')
            ->orderBy('code')
            ->get(['id', 'project_id', 'code', 'title', 'status']);

        $daysRaw = $this->extractGeneratedDailyLogDays($raw);
        $days = [];

        foreach ($daysRaw as $dayRaw) {
            if (! is_array($dayRaw)) {
                continue;
            }

            $date = $this->dateVal($dayRaw['date'] ?? $dayRaw['formDate'] ?? $dayRaw['form_date'] ?? null);

            if ($date === null || ! $this->isValidDateString($date)) {
                throw new AiException('La IA generó un día sin una fecha válida. Intenta describir mejor la solicitud.');
            }

            $isNonWorkingDay = $this->boolVal($dayRaw['is_non_working_day'] ?? $dayRaw['isNonWorkingDay'] ?? false);
            $items = [];

            if (! $isNonWorkingDay) {
                $itemsRaw = $dayRaw['items'] ?? $dayRaw['activities'] ?? [];

                if (is_array($itemsRaw)) {
                    foreach ($itemsRaw as $itemRaw) {
                        if (! is_array($itemRaw)) {
                            continue;
                        }

                        $project = $this->matchProject(
                            $itemRaw['project_code'] ?? $itemRaw['projectCode'] ?? $itemRaw['project_name'] ?? $itemRaw['project'] ?? null,
                            $projects,
                        );
                        $task = $this->matchTask($itemRaw, $tasks, $project?->id);
                        $activity = $this->str($itemRaw['activity'] ?? $itemRaw['description'] ?? '');

                        if ($activity === '' && $task !== null) {
                            $activity = (string) $task->title;
                        }

                        if ($activity === '') {
                            continue;
                        }

                        $start = $this->timeVal($itemRaw['start_time'] ?? $itemRaw['startTime'] ?? null);
                        $end = $this->timeVal($itemRaw['end_time'] ?? $itemRaw['endTime'] ?? null);

                        if ($start !== null && $end !== null && $end < $start) {
                            $start = null;
                            $end = null;
                        }

                        $computed = DailyLogItem::calculateMinutes($start, $end);
                        $minutes = $computed;

                        if ($minutes === null) {
                            $manualMinutes = $itemRaw['minutes'] ?? null;

                            if (is_numeric($manualMinutes)) {
                                $minutes = (int) $manualMinutes;
                            } elseif (is_numeric($itemRaw['hours'] ?? null)) {
                                $minutes = (int) round(((float) $itemRaw['hours']) * 60);
                            } else {
                                $minutes = 0;
                            }
                        }

                        $minutes = max(0, min(1440, (int) $minutes));
                        $taskCode = $this->str($itemRaw['task_code'] ?? $itemRaw['taskCode'] ?? '');
                        $taskTitle = $this->str($itemRaw['task_title'] ?? $itemRaw['taskTitle'] ?? '');

                        $items[] = [
                            'project_id' => $task?->project_id !== null
                                ? (int) $task->project_id
                                : ($project?->id !== null ? (int) $project->id : $projectId),
                            'task_id' => $task?->id !== null ? (int) $task->id : null,
                            'start_time' => $start,
                            'end_time' => $end,
                            'minutes' => $minutes,
                            'activity' => Str::limit($activity, 1000, ''),
                            'manual_minutes' => false,
                            'task_hint' => $task === null ? ($taskCode !== '' ? $taskCode : $taskTitle) : '',
                            'selected' => true,
                        ];
                    }
                }
            }

            if (! $isNonWorkingDay && $items === []) {
                throw new AiException('La IA no generó bloques de actividad para el día '.$date.'. Intenta describir mejor la solicitud.');
            }

            if (isset($days[$date])) {
                $days[$date]['isNonWorkingDay'] = $days[$date]['isNonWorkingDay'] && $isNonWorkingDay;
                $days[$date]['items'] = array_merge($days[$date]['items'], $items);

                if ($days[$date]['yesterdaySummary'] === '') {
                    $days[$date]['yesterdaySummary'] = Str::limit($this->str($dayRaw['summary'] ?? $dayRaw['yesterday_summary'] ?? $dayRaw['yesterdaySummary'] ?? ''), 5000, '');
                }

                if ($days[$date]['todayPlan'] === '') {
                    $days[$date]['todayPlan'] = Str::limit($this->str($dayRaw['next_plan'] ?? $dayRaw['today_plan'] ?? $dayRaw['todayPlan'] ?? ''), 5000, '');
                }

                if ($days[$date]['impediments'] === '') {
                    $days[$date]['impediments'] = Str::limit($this->str($dayRaw['impediments'] ?? ''), 5000, '');
                }

                continue;
            }

            $days[$date] = [
                'date' => $date,
                'isNonWorkingDay' => $isNonWorkingDay,
                'nonWorkingReason' => Str::limit($this->str($dayRaw['non_working_reason'] ?? $dayRaw['nonWorkingReason'] ?? ''), 180, ''),
                'yesterdaySummary' => Str::limit($this->str($dayRaw['summary'] ?? $dayRaw['yesterday_summary'] ?? $dayRaw['yesterdaySummary'] ?? ''), 5000, ''),
                'todayPlan' => Str::limit($this->str($dayRaw['next_plan'] ?? $dayRaw['today_plan'] ?? $dayRaw['todayPlan'] ?? ''), 5000, ''),
                'impediments' => Str::limit($this->str($dayRaw['impediments'] ?? ''), 5000, ''),
                'items' => $items,
                'existing_log_id' => null,
                'existing_items_count' => 0,
                'existing_total_minutes' => 0,
                'selected' => true,
            ];
        }

        if ($days === []) {
            throw new AiException('La IA no devolvió días válidos para el seguimiento diario. Intenta describir mejor la solicitud.');
        }

        ksort($days);
        $existingLogs = DailyLog::query()
            ->where('user_id', $userId)
            ->whereIn('date', array_keys($days))
            ->with('items')
            ->get()
            ->keyBy(static fn (DailyLog $log): string => $log->date?->toDateString() ?? '');

        foreach ($existingLogs as $date => $log) {
            if (! isset($days[$date])) {
                continue;
            }

            $days[$date]['existing_log_id'] = $log->id;
            $days[$date]['existing_items_count'] = $log->items->count();
            $days[$date]['existing_total_minutes'] = (int) $log->items->sum('minutes');
        }

        $taskUpdates = $this->normalizeDailyLogTaskUpdates($raw, $tasks);

        return [
            'days' => array_values($days),
            'task_updates' => array_values($taskUpdates),
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  Collection<int, Task>  $tasks
     * @return array<int, array<string, mixed>>
     */
    private function normalizeDailyLogTaskUpdates(array $raw, Collection $tasks): array
    {
        $updatesRaw = $raw['task_status_updates'] ?? $raw['taskUpdates'] ?? $raw['task_updates'] ?? [];

        if (! is_array($updatesRaw)) {
            return [];
        }

        $updates = [];

        foreach ($updatesRaw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $status = $this->normalizeDailyTaskStatusValue($row['status'] ?? '');

            if ($status === null) {
                continue;
            }

            $task = $this->matchTask($row, $tasks);

            if ($task === null || (string) $task->status === $status) {
                continue;
            }

            $updates[(int) $task->id] = [
                'task_id' => (int) $task->id,
                'task_code' => (string) $task->code,
                'task_title' => (string) $task->title,
                'current_status' => (string) $task->status,
                'status' => $status,
                'note' => Str::limit($this->str($row['note'] ?? $row['reason'] ?? ''), 500, ''),
                'selected' => true,
            ];
        }

        return $updates;
    }

    /**
     * Expands explicit "todas las tareas" requests to include every visible task of the
     * referenced project(s), because the language model may summarize the catalog.
     *
     * @param  array{days: array<int, array<string, mixed>>, task_updates: array<int, array<string, mixed>>}  $result
     * @param  Collection<int, Project>  $projects
     * @param  Collection<int, Task>  $tasks
     * @return array{days: array<int, array<string, mixed>>, task_updates: array<int, array<string, mixed>>}
     */
    private function expandBulkProjectTaskAssignments(
        array $result,
        string $prompt,
        Collection $projects,
        Collection $tasks,
        ?int $selectedProjectId,
    ): array {
        $days = is_array($result['days'] ?? null) ? $result['days'] : [];

        if ($days === []) {
            return $result;
        }

        $workingDayIndexes = [];

        foreach ($days as $dayIndex => $day) {
            if (is_array($day) && ! (bool) ($day['isNonWorkingDay'] ?? false)) {
                $workingDayIndexes[] = $dayIndex;
            }
        }

        if ($workingDayIndexes === []) {
            return $result;
        }

        $targets = $this->resolveBulkProjectTaskTargets(
            $prompt,
            $projects,
            $selectedProjectId,
            $workingDayIndexes,
            $days,
        );

        if ($targets === []) {
            return $result;
        }

        $updates = is_array($result['task_updates'] ?? null) ? $result['task_updates'] : [];
        $updateIndexesByTaskId = [];

        foreach ($updates as $updateIndex => $update) {
            if (is_array($update) && is_numeric($update['task_id'] ?? null)) {
                $updateIndexesByTaskId[(int) $update['task_id']] = $updateIndex;
            }
        }

        foreach ($targets as $projectId => $target) {
            $project = $projects->first(
                static fn (Project $candidate): bool => (int) $candidate->id === (int) $projectId,
            );

            if ($project === null) {
                continue;
            }

            $targetDayIndexes = is_array($target['day_indexes'] ?? null)
                ? array_values(array_intersect($workingDayIndexes, $target['day_indexes']))
                : $workingDayIndexes;

            if ($targetDayIndexes === []) {
                $targetDayIndexes = $workingDayIndexes;
            }

            $projectTasks = $tasks
                ->filter(static fn (Task $task): bool => (int) $task->project_id === (int) $projectId)
                ->values();

            if ($projectTasks->isEmpty()) {
                continue;
            }

            $projectTaskIds = [];

            foreach ($projectTasks as $task) {
                $projectTaskIds[(int) $task->id] = true;
            }

            $assignedTaskIds = [];
            $assignedTaskIdsByDay = [];
            $dayTaskCounts = [];

            foreach ($targetDayIndexes as $dayIndex) {
                $items = is_array($days[$dayIndex]['items'] ?? null) ? $days[$dayIndex]['items'] : [];
                $count = 0;
                $assignedTaskIdsByDay[$dayIndex] = [];

                foreach ($items as $item) {
                    if (! is_array($item) || ! is_numeric($item['task_id'] ?? null)) {
                        continue;
                    }

                    $taskId = (int) $item['task_id'];

                    if (! isset($projectTaskIds[$taskId])) {
                        continue;
                    }

                    $assignedTaskIds[$taskId] = true;
                    $assignedTaskIdsByDay[$dayIndex][$taskId] = true;
                    $count++;
                }

                $dayTaskCounts[$dayIndex] = $count;
            }

            $assignTaskOnEveryDay = (bool) ($target['tasks_on_every_day'] ?? false);

            foreach ($projectTasks as $task) {
                $taskId = (int) $task->id;

                if ($assignTaskOnEveryDay) {
                    foreach ($targetDayIndexes as $dayIndex) {
                        if (isset($assignedTaskIdsByDay[$dayIndex][$taskId])) {
                            continue;
                        }

                        if (! is_array($days[$dayIndex]['items'] ?? null)) {
                            $days[$dayIndex]['items'] = [];
                        }

                        $taskTitle = trim((string) $task->title);
                        $days[$dayIndex]['items'][] = [
                            'project_id' => (int) $projectId,
                            'task_id' => $taskId,
                            'start_time' => null,
                            'end_time' => null,
                            'minutes' => 15,
                            'activity' => Str::limit($taskTitle !== '' ? $taskTitle : (string) $task->code, 1000, ''),
                            'manual_minutes' => false,
                            'task_hint' => '',
                            'selected' => true,
                        ];
                        $assignedTaskIdsByDay[$dayIndex][$taskId] = true;
                        $dayTaskCounts[$dayIndex] = ($dayTaskCounts[$dayIndex] ?? 0) + 1;
                    }

                    continue;
                }

                if (isset($assignedTaskIds[$taskId])) {
                    continue;
                }

                $targetDayIndex = $targetDayIndexes[0];

                foreach ($targetDayIndexes as $dayIndex) {
                    if (($dayTaskCounts[$dayIndex] ?? 0) < ($dayTaskCounts[$targetDayIndex] ?? 0)) {
                        $targetDayIndex = $dayIndex;
                    }
                }

                if (! is_array($days[$targetDayIndex]['items'] ?? null)) {
                    $days[$targetDayIndex]['items'] = [];
                }

                $taskTitle = trim((string) $task->title);
                $days[$targetDayIndex]['items'][] = [
                    'project_id' => (int) $projectId,
                    'task_id' => $taskId,
                    'start_time' => null,
                    'end_time' => null,
                    'minutes' => 15,
                    'activity' => Str::limit($taskTitle !== '' ? $taskTitle : (string) $task->code, 1000, ''),
                    'manual_minutes' => false,
                    'task_hint' => '',
                    'selected' => true,
                ];
                $dayTaskCounts[$targetDayIndex] = ($dayTaskCounts[$targetDayIndex] ?? 0) + 1;
            }

            $dailyMinutes = $target['daily_minutes'] ?? null;

            if (is_int($dailyMinutes) && $dailyMinutes > 0) {
                foreach ($targetDayIndexes as $dayIndex) {
                    if (! is_array($days[$dayIndex]['items'] ?? null)) {
                        continue;
                    }

                    $blockIndexes = [];

                    foreach ($days[$dayIndex]['items'] as $itemIndex => $item) {
                        if (! is_array($item) || ! is_numeric($item['task_id'] ?? null)) {
                            continue;
                        }

                        if (isset($projectTaskIds[(int) $item['task_id']])) {
                            $blockIndexes[] = $itemIndex;
                        }
                    }

                    $blockCount = count($blockIndexes);

                    if ($blockCount === 0) {
                        continue;
                    }

                    $totalMinutes = max(1, min(1440, $dailyMinutes));
                    $baseMinutes = intdiv($totalMinutes, $blockCount);
                    $remainder = $totalMinutes % $blockCount;

                    foreach ($blockIndexes as $position => $itemIndex) {
                        $days[$dayIndex]['items'][$itemIndex]['minutes'] = $baseMinutes + ($position < $remainder ? 1 : 0);
                        $days[$dayIndex]['items'][$itemIndex]['start_time'] = null;
                        $days[$dayIndex]['items'][$itemIndex]['end_time'] = null;
                        $days[$dayIndex]['items'][$itemIndex]['manual_minutes'] = false;
                    }
                }
            }

            $targetStatus = $target['status'] ?? null;

            if (! is_string($targetStatus) || ! array_key_exists($targetStatus, Task::statuses())) {
                continue;
            }

            foreach ($projectTasks as $task) {
                $taskId = (int) $task->id;
                $currentStatus = (string) $task->status;

                if ($currentStatus === $targetStatus) {
                    if (isset($updateIndexesByTaskId[$taskId])) {
                        unset($updates[$updateIndexesByTaskId[$taskId]], $updateIndexesByTaskId[$taskId]);
                    }

                    continue;
                }

                $update = [
                    'task_id' => $taskId,
                    'task_code' => (string) $task->code,
                    'task_title' => (string) $task->title,
                    'current_status' => $currentStatus,
                    'status' => $targetStatus,
                    'note' => $targetStatus === Task::STATUS_DONE
                        ? 'Todas las tareas del proyecto '.$project->name.' completadas según el resumen.'
                        : 'Todas las tareas del proyecto '.$project->name.' actualizadas según el resumen.',
                    'selected' => true,
                ];

                if (isset($updateIndexesByTaskId[$taskId])) {
                    $updates[$updateIndexesByTaskId[$taskId]] = $update;

                    continue;
                }

                $updates[] = $update;
                $updateIndexesByTaskId[$taskId] = array_key_last($updates);
            }
        }

        return [
            'days' => array_values($days),
            'task_updates' => array_values($updates),
        ];
    }

    /**
     * @param  array{days: array<int, array<string, mixed>>, task_updates: array<int, array<string, mixed>>}  $result
     * @param  Collection<int, Task>  $tasks
     * @return array{days: array<int, array<string, mixed>>, task_updates: array<int, array<string, mixed>>}
     */
    private function balanceAndScheduleDailyLogItems(array $result, Collection $tasks): array
    {
        $days = is_array($result['days'] ?? null) ? $result['days'] : [];
        $tasksById = $tasks->keyBy(static fn (Task $task): int => (int) $task->id);

        foreach ($days as $dayIndex => $day) {
            if (
                ! is_array($day)
                || (bool) ($day['isNonWorkingDay'] ?? false)
                || ! is_array($day['items'] ?? null)
                || $day['items'] === []
            ) {
                continue;
            }

            $durations = $this->allocateDailyLogDurations($day['items'], $tasksById);
            $cursor = self::DAILY_LOG_WORKDAY_START;

            foreach ($day['items'] as $itemIndex => $item) {
                if (! is_array($item)) {
                    continue;
                }

                if ($cursor >= self::DAILY_LOG_LUNCH_START && $cursor < self::DAILY_LOG_LUNCH_END) {
                    $cursor = self::DAILY_LOG_LUNCH_END;
                }

                $minutes = max(1, min(self::DAILY_LOG_MAX_WORK_MINUTES, (int) ($durations[$itemIndex] ?? 0)));
                $end = min(self::DAILY_LOG_WORKDAY_END, $cursor + $minutes);

                if ($end <= $cursor) {
                    continue;
                }

                $days[$dayIndex]['items'][$itemIndex]['start_time'] = $this->formatDailyLogTime($cursor);
                $days[$dayIndex]['items'][$itemIndex]['end_time'] = $this->formatDailyLogTime($end);
                $days[$dayIndex]['items'][$itemIndex]['minutes'] = $end - $cursor;
                $days[$dayIndex]['items'][$itemIndex]['manual_minutes'] = false;
                $cursor = $end;
            }
        }

        return [
            'days' => array_values($days),
            'task_updates' => is_array($result['task_updates'] ?? null)
                ? array_values($result['task_updates'])
                : [],
        ];
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @param  Collection<int, Task>  $tasksById
     * @return array<int|string, int>
     */
    private function allocateDailyLogDurations(array $items, Collection $tasksById): array
    {
        $itemIndexes = array_keys($items);
        $itemCount = count($itemIndexes);

        if ($itemCount === 0) {
            return [];
        }

        $slotMinutes = $itemCount <= intdiv(self::DAILY_LOG_MAX_WORK_MINUTES, self::DAILY_LOG_TIME_SLOT)
            ? self::DAILY_LOG_TIME_SLOT
            : max(1, intdiv(self::DAILY_LOG_MAX_WORK_MINUTES, $itemCount));
        $requestedMinutes = 0;
        $weights = [];

        foreach ($itemIndexes as $itemIndex) {
            $item = is_array($items[$itemIndex] ?? null) ? $items[$itemIndex] : [];
            $requested = max(0, (int) ($item['minutes'] ?? 0));
            $requestedMinutes += $requested;

            $taskId = $item['task_id'] ?? null;
            $task = is_numeric($taskId) ? $tasksById->get((int) $taskId) : null;
            $weights[$itemIndex] = $this->dailyLogComplexityWeight($item, $task instanceof Task ? $task : null);
        }

        $minimumMinutes = min(self::DAILY_LOG_MAX_WORK_MINUTES, $itemCount * $slotMinutes);
        $targetMinutes = max($minimumMinutes, min(self::DAILY_LOG_MAX_WORK_MINUTES, $requestedMinutes));
        $maximumSlots = intdiv(self::DAILY_LOG_MAX_WORK_MINUTES, $slotMinutes);
        $slotCount = min($maximumSlots, max($itemCount, (int) round($targetMinutes / $slotMinutes)));
        $extraSlots = max(0, $slotCount - $itemCount);
        $weightTotal = array_sum($weights);
        $allocations = [];
        $remainders = [];

        foreach ($itemIndexes as $itemIndex) {
            $allocations[$itemIndex] = 1;
            $exactShare = $weightTotal > 0
                ? $extraSlots * ($weights[$itemIndex] / $weightTotal)
                : ($itemCount > 0 ? $extraSlots / $itemCount : 0);
            $extra = (int) floor($exactShare);
            $allocations[$itemIndex] += $extra;
            $remainders[$itemIndex] = $exactShare - $extra;
        }

        $unassignedSlots = $slotCount - array_sum($allocations);
        usort($itemIndexes, function (int|string $left, int|string $right) use ($remainders): int {
            $comparison = $remainders[$right] <=> $remainders[$left];

            return $comparison !== 0
                ? $comparison
                : ((int) $left <=> (int) $right);
        });

        while ($unassignedSlots > 0 && $itemIndexes !== []) {
            foreach ($itemIndexes as $itemIndex) {
                if ($unassignedSlots === 0) {
                    break;
                }

                $allocations[$itemIndex]++;
                $unassignedSlots--;
            }
        }

        $durations = [];

        foreach ($allocations as $itemIndex => $slots) {
            $durations[$itemIndex] = (int) $slots * $slotMinutes;
        }

        return $durations;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function dailyLogComplexityWeight(array $item, ?Task $task): float
    {
        $activity = $this->str($item['activity'] ?? '');
        $text = $this->normalizeMatchText(implode(' ', array_filter([
            $activity,
            $task?->title,
            $task?->description,
        ], static fn (mixed $value): bool => is_string($value) && trim($value) !== '')));
        $priorityWeight = match ($task?->priority) {
            Task::PRIORITY_HIGH => 1.35,
            Task::PRIORITY_MEDIUM => 1.15,
            default => 1.0,
        };
        $complexityKeywords = [
            'api',
            'arquitectura',
            'autenticacion',
            'autorizacion',
            'base de datos',
            'despliegue',
            'integracion',
            'migracion',
            'modulo',
            'optimiza',
            'refactor',
            'reporte',
            'seguridad',
            'prueba',
        ];
        $keywordMatches = 0;

        foreach ($complexityKeywords as $keyword) {
            if ($this->normalizedTextContains($text, $keyword)) {
                $keywordMatches++;
            }
        }

        $contentWeight = 1
            + min(0.35, Str::length($text) / 3000)
            + min(0.75, $keywordMatches * 0.15);
        $durationEvidence = max(0.75, min(1.75, max(0, (int) ($item['minutes'] ?? 0)) / 60));

        return max(0.75, min(3.5, $priorityWeight * $contentWeight * $durationEvidence));
    }

    private function formatDailyLogTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @param  array<int, int>  $workingDayIndexes
     * @param  array<int, array<string, mixed>>  $days
     * @return array<int, array{status: ?string, day_indexes: array<int, int>, daily_minutes: ?int, tasks_on_every_day: bool}>
     */
    private function resolveBulkProjectTaskTargets(
        string $prompt,
        Collection $projects,
        ?int $selectedProjectId,
        array $workingDayIndexes,
        array $days,
    ): array {
        $sentences = preg_split('/(?<!\d)\.(?!\d)|[!?;\r\n]+/u', $prompt) ?: [$prompt];
        $targets = [];
        $lastProjectIds = [];
        $lastDayIndexes = [];

        foreach ($sentences as $sentence) {
            $normalized = $this->normalizeMatchText($sentence);

            if ($normalized === '') {
                continue;
            }

            $matchedProjectIds = $this->matchProjectsInNormalizedText($normalized, $projects);
            $explicitDayIndexes = $this->resolveWeekdayDayIndexes($normalized, $workingDayIndexes, $days);
            $hasBulkPhrase = $this->isBulkTaskRequest($normalized);
            $dayBackReference = preg_match('/\b(?:este|ese|aquel|dicho|mismo)\s+dia\b/u', $normalized) === 1;
            $projectBackReference = preg_match('/\b(?:en el cual|del cual|dicho proyecto|mismo proyecto|este proyecto|ese proyecto)\b/u', $normalized) === 1;

            if ($explicitDayIndexes !== []) {
                $lastDayIndexes = $explicitDayIndexes;
            }

            $sentenceProjectIds = $matchedProjectIds;

            if ($sentenceProjectIds === [] && $lastProjectIds !== [] && ($projectBackReference || $hasBulkPhrase)) {
                $sentenceProjectIds = $lastProjectIds;
            }

            if ($matchedProjectIds !== []) {
                $lastProjectIds = $matchedProjectIds;
            }

            $sentenceDayIndexes = $explicitDayIndexes;

            if ($sentenceDayIndexes === []) {
                if ($lastDayIndexes !== [] && ($dayBackReference || ($matchedProjectIds === [] && $sentenceProjectIds !== []))) {
                    $sentenceDayIndexes = $lastDayIndexes;
                } else {
                    $sentenceDayIndexes = $workingDayIndexes;
                }
            }

            if (! $hasBulkPhrase) {
                continue;
            }

            if ($sentenceProjectIds === [] && $selectedProjectId !== null) {
                $sentenceProjectIds = [$selectedProjectId];
            }

            if ($sentenceProjectIds === []) {
                $sentenceProjectIds = $this->inferBulkProjectIdsFromDayItems(
                    $sentenceDayIndexes,
                    $days,
                    $projects,
                );
            }

            if ($sentenceProjectIds === []) {
                continue;
            }

            $status = $this->resolveBulkTaskStatus($normalized);
            $dailyMinutes = $this->parseDailyMinutes($sentence);
            $tasksOnEveryDay = $this->requestsTasksOnEveryDay($normalized);

            foreach ($sentenceProjectIds as $projectId) {
                $projectId = (int) $projectId;
                $dayIndexes = array_values(array_unique($sentenceDayIndexes));

                if (! isset($targets[$projectId])) {
                    $targets[$projectId] = [
                        'status' => $status,
                        'day_indexes' => $dayIndexes,
                        'daily_minutes' => $dailyMinutes,
                        'tasks_on_every_day' => $tasksOnEveryDay,
                    ];

                    continue;
                }

                $targets[$projectId]['day_indexes'] = array_values(array_unique([
                    ...$targets[$projectId]['day_indexes'],
                    ...$dayIndexes,
                ]));

                if ($status !== null && $targets[$projectId]['status'] !== Task::STATUS_DONE) {
                    $targets[$projectId]['status'] = $status;
                }

                if ($dailyMinutes !== null) {
                    $targets[$projectId]['daily_minutes'] = $dailyMinutes;
                }

                $targets[$projectId]['tasks_on_every_day'] = $targets[$projectId]['tasks_on_every_day']
                    || $tasksOnEveryDay;
            }
        }

        return $targets;
    }

    private function isBulkTaskRequest(string $normalizedText): bool
    {
        if (
            preg_match(
                '/\bno\s+(?:\w+\s+){0,3}(?:todas?\s+las?\s+tareas|todos?\s+los?\s+pendientes|cada\s+una\s+de\s+las\s+tareas|la\s+totalidad\s+de\s+las\s+tareas)\b/u',
                $normalizedText,
            ) === 1
        ) {
            return false;
        }

        if (
            preg_match(
                '/\b(?:todas?\s+las?\s+tareas|todos?\s+los?\s+pendientes|cada\s+una\s+de\s+las\s+tareas|la\s+totalidad\s+de\s+las?\s+tareas|todas?\s+las?\s+actividades\s+del?\s+proyecto)\b/u',
                $normalizedText,
            ) === 1
        ) {
            return true;
        }

        return preg_match('/\btareas\b/u', $normalizedText) === 1
            && preg_match('/\b(?:en su totalidad|al completo|al cien por ciento|100 por ciento|sin omitir ninguna|sin excepciones)\b/u', $normalizedText) === 1;
    }

    private function requestsTasksOnEveryDay(string $normalizedText): bool
    {
        return preg_match(
            '/\b(?:(?:todas?\s+las?\s+tareas|todos?\s+los?\s+pendientes).{0,45}(?:cada|todos?\s+los?)\s+dias?|(?:cada|todos?\s+los?)\s+dias?.{0,45}(?:todas?\s+las?\s+tareas|todos?\s+los?\s+pendientes))\b/u',
            $normalizedText,
        ) === 1;
    }

    /**
     * @param  array<int, int>  $dayIndexes
     * @param  array<int, array<string, mixed>>  $days
     * @param  Collection<int, Project>  $projects
     * @return array<int, int>
     */
    private function inferBulkProjectIdsFromDayItems(
        array $dayIndexes,
        array $days,
        Collection $projects,
    ): array {
        $scores = [];

        foreach ($dayIndexes as $dayIndex) {
            $items = is_array($days[$dayIndex]['items'] ?? null) ? $days[$dayIndex]['items'] : [];

            foreach ($items as $item) {
                if (! is_array($item) || ! is_numeric($item['project_id'] ?? null)) {
                    continue;
                }

                $projectId = (int) $item['project_id'];

                if (! $projects->contains(static fn (Project $project): bool => (int) $project->id === $projectId)) {
                    continue;
                }

                $scores[$projectId] = ($scores[$projectId] ?? 0)
                    + (is_numeric($item['task_id'] ?? null) ? 2 : 1);
            }
        }

        if ($scores === []) {
            return [];
        }

        arsort($scores);
        $bestScore = reset($scores);
        $bestProjectIds = [];

        foreach ($scores as $projectId => $score) {
            if ($score !== $bestScore) {
                continue;
            }

            $bestProjectIds[] = (int) $projectId;
        }

        return count($bestProjectIds) === 1 ? $bestProjectIds : [];
    }

    /**
     * @param  array<int, int>  $workingDayIndexes
     * @param  array<int, array<string, mixed>>  $days
     * @return array<int, int>
     */
    private function resolveWeekdayDayIndexes(
        string $normalizedText,
        array $workingDayIndexes,
        array $days,
    ): array {
        $weekdayNumbers = [
            'domingo' => 0,
            'lunes' => 1,
            'martes' => 2,
            'miercoles' => 3,
            'jueves' => 4,
            'viernes' => 5,
            'sabado' => 6,
        ];
        $matchedWeekdays = [];
        $weekdayPattern = 'lunes|martes|miercoles|jueves|viernes|sabado|domingo';

        if (preg_match_all('/\b('.$weekdayPattern.')\b/u', $normalizedText, $matches) < 1) {
            return [];
        }

        foreach ($matches[1] as $weekdayName) {
            if (isset($weekdayNumbers[$weekdayName])) {
                $matchedWeekdays[$weekdayNumbers[$weekdayName]] = true;
            }
        }

        $rangePatterns = [
            '/\b('.$weekdayPattern.')\s+(?:a|al|hasta)\s+(?:el\s+)?('.$weekdayPattern.')\b/u',
            '/\bentre\s+(?:el\s+)?('.$weekdayPattern.')\s+y\s+(?:el\s+)?('.$weekdayPattern.')\b/u',
        ];

        foreach ($rangePatterns as $rangePattern) {
            if (preg_match_all($rangePattern, $normalizedText, $rangeMatches, PREG_SET_ORDER) < 1) {
                continue;
            }

            foreach ($rangeMatches as $rangeMatch) {
                $startWeekday = $weekdayNumbers[$rangeMatch[1]] ?? null;
                $endWeekday = $weekdayNumbers[$rangeMatch[2]] ?? null;

                if ($startWeekday === null || $endWeekday === null) {
                    continue;
                }

                $currentWeekday = $startWeekday;

                for ($step = 0; $step < 7; $step++) {
                    $matchedWeekdays[$currentWeekday] = true;

                    if ($currentWeekday === $endWeekday) {
                        break;
                    }

                    $currentWeekday = ($currentWeekday + 1) % 7;
                }
            }
        }

        $resolved = [];

        foreach ($workingDayIndexes as $dayIndex) {
            $dateValue = $days[$dayIndex]['date'] ?? null;

            if (! is_string($dateValue) || $dateValue === '') {
                continue;
            }

            try {
                $date = Carbon::parse($dateValue);
            } catch (Throwable) {
                continue;
            }

            if (isset($matchedWeekdays[$date->dayOfWeek])) {
                $resolved[] = $dayIndex;
            }
        }

        return $resolved;
    }

    private function parseDailyMinutes(string $sentence): ?int
    {
        $text = Str::lower(Str::ascii($sentence));
        $hours = null;

        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(?:horas?|hrs?|hs?|h)?\.?\s*(?:diarias?|diarios?|al\s+dia|por\s+dia|cada\s+dia)\b/u', $text, $matches) === 1) {
            $hours = (float) str_replace(',', '.', $matches[1]);
        } elseif (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(?:horas?|hrs?|hs?|h)\s*\/\s*dia\b/u', $text, $matches) === 1) {
            $hours = (float) str_replace(',', '.', $matches[1]);
        }

        if ($hours === null || $hours <= 0) {
            return null;
        }

        return max(1, min(1440, (int) round($hours * 60)));
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @return array<int, int>
     */
    private function matchProjectsInNormalizedText(string $text, Collection $projects): array
    {
        $direct = [];

        foreach ($projects as $project) {
            $projectId = (int) $project->id;
            $code = $this->normalizeMatchText((string) $project->code);
            $name = $this->normalizeMatchText((string) $project->name);

            if ($name !== '' && $this->normalizedTextContains($text, $name)) {
                $direct[$projectId] = strlen($name) + 1;

                continue;
            }

            if ($code !== '' && $this->normalizedTextContains($text, $code)) {
                $direct[$projectId] = strlen($code);
            }
        }

        if ($direct !== []) {
            arsort($direct);
            $matched = [];

            foreach ($direct as $projectId => $length) {
                $project = $projects->first(
                    static fn (Project $candidate): bool => (int) $candidate->id === (int) $projectId,
                );
                $name = $project !== null ? $this->normalizeMatchText((string) $project->name) : '';
                $containedInLongerMatch = false;

                foreach ($matched as $matchedProjectId) {
                    $other = $projects->first(
                        static fn (Project $candidate): bool => (int) $candidate->id === (int) $matchedProjectId,
                    );
                    $otherName = $other !== null ? $this->normalizeMatchText((string) $other->name) : '';

                    if ($name !== '' && $otherName !== '' && str_contains($otherName, $name)) {
                        $containedInLongerMatch = true;

                        break;
                    }
                }

                if (! $containedInLongerMatch) {
                    $matched[] = $projectId;
                }
            }

            return $matched;
        }

        $bestScore = 0;
        $fallback = [];

        foreach ($projects as $project) {
            $name = $this->normalizeMatchText((string) $project->name);

            if ($name === '') {
                continue;
            }

            $tokens = array_values(array_unique(array_filter(
                explode(' ', $name),
                static fn (string $token): bool => strlen($token) >= 4 && ! in_array($token, [
                    'sistema',
                    'proyecto',
                    'proyectos',
                    'gestion',
                    'aplicacion',
                    'plataforma',
                    'software',
                    'web',
                    'app',
                ], true),
            )));

            if ($tokens === []) {
                continue;
            }

            $hits = count(array_filter(
                $tokens,
                fn (string $token): bool => $this->normalizedTextContains($text, $token),
            ));

            if ($hits === 0) {
                continue;
            }

            if ($hits > $bestScore) {
                $bestScore = $hits;
                $fallback = [(int) $project->id];
            } elseif ($hits === $bestScore) {
                $fallback[] = (int) $project->id;
            }
        }

        return $fallback;
    }

    private function resolveBulkTaskStatus(string $normalizedText): ?string
    {
        if (preg_match('/(?:complet(?:e|o|amos|aron|aste|ado|ada|ados|adas|as|en)|termin(?:e|o|amos|aron|aste|ado|ada|ados|adas|as|en)|finalic(?:e|o|amos|aron|aste|ado|ada|ados|adas|as|en)|finaliz(?:e|o|amos|aron|aste|ado|ada|ados|adas|as|en)|realic(?:e|amos|aron|aste|ado|ada|ados|adas|as|en)|\bhiz[eo]\b|\bhic(?:e|iste|imos|ieron)\b|\bhech(?:o|a|os|as)\b|\bacab(?:e|o|amos|aron|aste|ado|ada|ados|adas)\b|\bcerr(?:e|o|amos|aron|aste|ado|ada|ados|adas)\b|\bdone\b)/u', $normalizedText) === 1) {
            return Task::STATUS_DONE;
        }

        if (preg_match('/(?:avanc(?:e|o|amos|aron|aste|ado|ada)|avanz(?:o|amos|aron|aste|ado|ada)|realizando|haciendo|trabajando|progreso|en curso|in progress)/u', $normalizedText) === 1) {
            return Task::STATUS_IN_PROGRESS;
        }

        return null;
    }

    private function normalizeMatchText(string $value): string
    {
        $normalized = Str::lower(Str::ascii(trim($value)));
        $normalized = preg_replace('/[^a-z0-9]+/', ' ', $normalized) ?? $normalized;

        return trim($normalized);
    }

    private function normalizedTextContains(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return false;
        }

        return preg_match('/(?<![a-z0-9])'.preg_quote($needle, '/').'(?![a-z0-9])/u', $haystack) === 1;
    }

    /**
     * @return array<int, mixed>
     */
    private function extractGeneratedDailyLogDays(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        if (array_is_list($payload)) {
            return $payload;
        }

        foreach (['days', 'daily_logs', 'dailyLogs', 'registros', 'data', 'result'] as $key) {
            if (! array_key_exists($key, $payload) || ! is_array($payload[$key])) {
                continue;
            }

            $candidate = $payload[$key];

            if ($candidate === []) {
                continue;
            }

            if (array_is_list($candidate)) {
                return $candidate;
            }

            if (array_key_exists('days', $candidate) || array_key_exists('daily_logs', $candidate)) {
                return $this->extractGeneratedDailyLogDays($candidate);
            }
        }

        if (isset($payload['date']) || isset($payload['formDate']) || isset($payload['form_date'])) {
            return [$payload];
        }

        return [];
    }

    /**
     * @param  Collection<int, Project>  $projects
     */
    private function matchProject(mixed $reference, Collection $projects): ?Project
    {
        $needle = Str::lower(trim($this->str($reference)));

        if ($needle === '') {
            return null;
        }

        return $projects->first(static function (Project $project) use ($needle): bool {
            return Str::lower(trim((string) $project->code)) === $needle
                || Str::lower(trim((string) $project->name)) === $needle
                || (string) $project->id === $needle;
        });
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  Collection<int, Task>  $tasks
     */
    private function matchTask(array $row, Collection $tasks, ?int $preferredProjectId = null): ?Task
    {
        $code = Str::upper(trim($this->str($row['task_code'] ?? $row['taskCode'] ?? '')));

        if ($code !== '') {
            $task = $tasks->first(static fn (Task $candidate): bool => Str::upper(trim((string) $candidate->code)) === $code);

            if ($task !== null) {
                return $task;
            }
        }

        $title = Str::lower(trim($this->str($row['task_title'] ?? $row['taskTitle'] ?? '')));

        if ($title !== '') {
            $matches = $tasks
                ->filter(static fn (Task $candidate): bool => Str::lower(trim((string) $candidate->title)) === $title)
                ->values();

            if ($matches->isNotEmpty()) {
                if ($preferredProjectId !== null) {
                    $preferred = $matches->first(static fn (Task $candidate): bool => (int) $candidate->project_id === $preferredProjectId);

                    if ($preferred !== null) {
                        return $preferred;
                    }
                }

                return $matches->first();
            }
        }

        $taskId = $row['task_id'] ?? $row['taskId'] ?? null;

        if (is_numeric($taskId)) {
            return $tasks->first(static fn (Task $candidate): bool => (int) $candidate->id === (int) $taskId);
        }

        return null;
    }

    private function normalizeDailyTaskStatusValue(mixed $value): ?string
    {
        $status = Str::lower(trim($this->str($value)));
        $aliases = [
            'completada' => Task::STATUS_DONE,
            'completado' => Task::STATUS_DONE,
            'completed' => Task::STATUS_DONE,
            'finalizada' => Task::STATUS_DONE,
            'done' => Task::STATUS_DONE,
            'en progreso' => Task::STATUS_IN_PROGRESS,
            'en_progreso' => Task::STATUS_IN_PROGRESS,
            'in progress' => Task::STATUS_IN_PROGRESS,
            'in_progress' => Task::STATUS_IN_PROGRESS,
            'pendiente' => Task::STATUS_PENDING,
            'pending' => Task::STATUS_PENDING,
            'abierta' => Task::STATUS_PENDING,
            'open' => Task::STATUS_PENDING,
        ];
        $normalized = $aliases[$status] ?? $status;

        return array_key_exists($normalized, Task::statuses()) ? $normalized : null;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeMeetingMinutes(array $raw): array
    {
        $attendees = [];

        if (is_array($raw['attendees'] ?? null)) {
            foreach ($raw['attendees'] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $name = $this->str($row['name'] ?? '');
                $role = $this->str($row['role'] ?? '');

                if ($name === '' && $role === '') {
                    continue;
                }

                $attendees[] = ['name' => $name, 'role' => $role];
            }
        }

        $actionItems = [];

        if (is_array($raw['action_items'] ?? $raw['actionItems'] ?? null)) {
            foreach (($raw['action_items'] ?? $raw['actionItems']) as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $description = $this->str($row['description'] ?? '');
                $responsible = $this->str($row['responsible'] ?? '');
                $dueDate = $this->dateVal($row['due_date'] ?? $row['dueDate'] ?? null);

                if ($description === '' && $responsible === '' && $dueDate === null) {
                    continue;
                }

                $actionItems[] = [
                    'description' => $description,
                    'responsible' => $responsible,
                    'due_date' => $dueDate,
                    'converted_task_id' => null,
                ];
            }
        }

        $data = [
            'title' => $this->str($raw['title'] ?? ''),
            'meetingDate' => $this->dateVal($raw['meeting_date'] ?? $raw['meetingDate'] ?? null) ?? Carbon::today()->toDateString(),
            'startTime' => $this->timeVal($raw['start_time'] ?? $raw['startTime'] ?? null),
            'endTime' => $this->timeVal($raw['end_time'] ?? $raw['endTime'] ?? null),
            'locationOrLink' => $this->str($raw['location_or_link'] ?? $raw['locationOrLink'] ?? ''),
            'attendees' => $attendees,
            'agenda' => $this->str($raw['agenda'] ?? ''),
            'notes' => $this->str($raw['notes'] ?? ''),
            'agreements' => $this->str($raw['agreements'] ?? ''),
            'actionItems' => $actionItems,
        ];

        $rules = [
            'title' => ['required', 'string', 'max:180'],
            'meetingDate' => ['required', 'date_format:Y-m-d'],
            'startTime' => ['nullable', 'date_format:H:i'],
            'endTime' => ['nullable', 'date_format:H:i'],
            'locationOrLink' => ['nullable', 'string', 'max:180'],
            'attendees' => ['array'],
            'attendees.*.name' => ['required', 'string', 'max:120'],
            'attendees.*.role' => ['nullable', 'string', 'max:120'],
            'actionItems' => ['array'],
            'actionItems.*.description' => ['required', 'string', 'max:500'],
            'actionItems.*.responsible' => ['nullable', 'string', 'max:120'],
            'actionItems.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'agenda' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'agreements' => ['nullable', 'string', 'max:20000'],
        ];

        $this->validateOrFail($data, $rules, [
            'title.required' => 'El título del acta de reunión es obligatorio.',
            'title.max' => 'El título del acta no puede superar los 180 caracteres.',
            'meetingDate.required' => 'La fecha de la reunión es obligatoria.',
            'meetingDate.date_format' => 'La fecha de la reunión no tiene un formato válido.',
            'startTime.date_format' => 'La hora de inicio no tiene un formato válido.',
            'endTime.date_format' => 'La hora fin no tiene un formato válido.',
            'locationOrLink.max' => 'El lugar o enlace no puede superar los 180 caracteres.',
            'attendees.*.name.required' => 'Cada asistente debe tener un nombre.',
            'attendees.*.name.max' => 'El nombre del asistente no puede superar los 120 caracteres.',
            'attendees.*.role.max' => 'El rol del asistente no puede superar los 120 caracteres.',
            'actionItems.*.description.required' => 'Cada compromiso debe tener una descripción.',
            'actionItems.*.description.max' => 'La descripción del compromiso no puede superar los 500 caracteres.',
            'actionItems.*.responsible.max' => 'El responsable no puede superar los 120 caracteres.',
            'actionItems.*.due_date.date_format' => 'La fecha límite de un compromiso no tiene un formato válido.',
            'agenda.max' => 'La agenda no puede superar los 10000 caracteres.',
            'notes.max' => 'Las notas no pueden superar los 20000 caracteres.',
            'agreements.max' => 'Los acuerdos no pueden superar los 20000 caracteres.',
        ]);

        if ($data['startTime'] !== null && $data['endTime'] !== null && $data['endTime'] < $data['startTime']) {
            throw new AiException('La IA generó una hora fin anterior a la hora de inicio de la reunión.');
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeDeliveryActs(array $raw): array
    {
        $statusRaw = strtolower($this->str($raw['status'] ?? DeliveryAct::STATUS_DRAFT));

        $status = match ($statusRaw) {
            'borrador', 'draft' => DeliveryAct::STATUS_DRAFT,
            'entregada', 'entregado', 'delivered' => DeliveryAct::STATUS_DELIVERED,
            'aceptada', 'aceptado', 'accepted' => DeliveryAct::STATUS_ACCEPTED,
            default => DeliveryAct::STATUS_DRAFT,
        };

        $deliverables = [];

        if (is_array($raw['deliverables'] ?? null)) {
            foreach ($raw['deliverables'] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $name = $this->str($row['name'] ?? '');
                $type = $this->str($row['type'] ?? '');
                $notes = $this->str($row['notes'] ?? '');

                if ($name === '' && $type === '' && $notes === '') {
                    continue;
                }

                $deliverables[] = ['name' => $name, 'type' => $type, 'notes' => $notes];
            }
        }

        $deliveredBy = $this->str($raw['delivered_by'] ?? $raw['deliveredBy'] ?? '');
        $receivedBy = $this->str($raw['received_by'] ?? $raw['receivedBy'] ?? '');
        $version = $this->str($raw['version_or_milestone'] ?? $raw['versionOrMilestone'] ?? '');

        $data = [
            'title' => $this->str($raw['title'] ?? ''),
            'deliveryDate' => $this->dateVal($raw['delivery_date'] ?? $raw['deliveryDate'] ?? null) ?? Carbon::today()->toDateString(),
            'versionOrMilestone' => $version !== '' ? $version : null,
            'status' => $status,
            'deliveredBy' => $deliveredBy !== '' ? $deliveredBy : null,
            'receivedBy' => $receivedBy !== '' ? $receivedBy : null,
            'summary' => $this->str($raw['summary'] ?? ''),
            'deliverables' => $deliverables,
            'acceptanceCriteria' => $this->str($raw['acceptance_criteria'] ?? $raw['acceptanceCriteria'] ?? ''),
            'observations' => $this->str($raw['observations'] ?? ''),
        ];

        $this->validateOrFail($data, [
            'title' => ['required', 'string', 'max:180'],
            'deliveryDate' => ['required', 'date_format:Y-m-d'],
            'versionOrMilestone' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'string', Rule::in(array_keys(DeliveryAct::statuses()))],
            'deliveredBy' => ['nullable', 'string', 'max:150'],
            'receivedBy' => ['nullable', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'deliverables' => ['array'],
            'deliverables.*.name' => ['required', 'string', 'max:150'],
            'deliverables.*.type' => ['nullable', 'string', 'max:100'],
            'deliverables.*.notes' => ['nullable', 'string', 'max:500'],
            'acceptanceCriteria' => ['nullable', 'string', 'max:20000'],
            'observations' => ['nullable', 'string', 'max:20000'],
        ], [
            'title.required' => 'El título del acta de entrega es obligatorio.',
            'title.max' => 'El título del acta de entrega no puede superar los 180 caracteres.',
            'deliveryDate.required' => 'La fecha de entrega es obligatoria.',
            'deliveryDate.date_format' => 'La fecha de entrega no tiene un formato válido.',
            'versionOrMilestone.max' => 'La versión o hito no puede superar los 80 caracteres.',
            'status.in' => 'El estado del acta de entrega no es válido.',
            'deliveredBy.max' => 'El nombre de quien entrega no puede superar los 150 caracteres.',
            'receivedBy.max' => 'El nombre de quien recibe no puede superar los 150 caracteres.',
            'summary.max' => 'El resumen no puede superar los 10000 caracteres.',
            'deliverables.*.name.required' => 'Cada entregable debe tener un nombre.',
            'deliverables.*.name.max' => 'El nombre del entregable no puede superar los 150 caracteres.',
            'deliverables.*.type.max' => 'El tipo del entregable no puede superar los 100 caracteres.',
            'deliverables.*.notes.max' => 'La observación del entregable no puede superar los 500 caracteres.',
            'acceptanceCriteria.max' => 'Los criterios de aceptación no pueden superar los 20000 caracteres.',
            'observations.max' => 'Las observaciones no pueden superar los 20000 caracteres.',
        ]);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeRequirementsSpec(array $raw): array
    {
        $get = fn (string $snake, string $camel, mixed $default = null): mixed => $raw[$snake] ?? $raw[$camel] ?? $default;

        $version = $this->str($raw['version'] ?? '');
        $organization = $this->str($raw['organization'] ?? '');
        $responsibleArea = $this->str($raw['responsible_area'] ?? $raw['responsibleArea'] ?? '');

        $scopeModules = $this->normalizeRows($get('scope_modules', 'scopeModules', []), ['module', 'scope_description'], [
            'module' => static fn (array $row): string => (string) ($row['module'] ?? $row['name'] ?? ''),
            'scope_description' => static fn (array $row): string => (string) ($row['scope_description'] ?? $row['description'] ?? $row['scope'] ?? ''),
        ]);

        $lifecycleStates = $this->normalizeRows($get('lifecycle_states', 'lifecycleStates', []), ['state', 'responsible', 'description'], [
            'state' => static fn (array $row): string => (string) ($row['state'] ?? $row['name'] ?? ''),
            'responsible' => static fn (array $row): string => (string) ($row['responsible'] ?? ''),
            'description' => static fn (array $row): string => (string) ($row['description'] ?? ''),
        ]);

        $userRoles = $this->normalizeRows($get('user_roles', 'userRoles', []), ['role_name', 'scope_route', 'responsibilities'], [
            'role_name' => static fn (array $row): string => (string) ($row['role_name'] ?? $row['role'] ?? $row['name'] ?? ''),
            'scope_route' => static fn (array $row): string => (string) ($row['scope_route'] ?? $row['route'] ?? ''),
            'responsibilities' => static fn (array $row): string => (string) ($row['responsibilities'] ?? $row['responsibility'] ?? ''),
        ]);

        $technicalAnnex = $this->normalizeRows($get('technical_annex_entities', 'technicalAnnexEntities', []), ['entity', 'attributes', 'function'], [
            'entity' => static fn (array $row): string => (string) ($row['entity'] ?? $row['name'] ?? ''),
            'attributes' => static fn (array $row): string => is_array($row['attributes'] ?? null) ? implode(', ', array_map('strval', $row['attributes'])) : (string) ($row['attributes'] ?? ''),
            'function' => static fn (array $row): string => (string) ($row['function'] ?? $row['description'] ?? ''),
        ]);

        $data = [
            'title' => $this->str($raw['title'] ?? ''),
            'subtitle' => $this->str($raw['subtitle'] ?? ''),
            'version' => $version !== '' ? $version : SoftwareRequirementSpec::DEFAULT_VERSION,
            'issueDate' => $this->dateVal($raw['issue_date'] ?? $raw['issueDate'] ?? null) ?? Carbon::today()->toDateString(),
            'organization' => $organization !== '' ? $organization : SoftwareRequirementSpec::DEFAULT_ORGANIZATION,
            'responsibleArea' => $responsibleArea !== '' ? $responsibleArea : SoftwareRequirementSpec::DEFAULT_RESPONSIBLE_AREA,
            'sourceDocumentLabel' => $this->str($get('source_document_label', 'sourceDocumentLabel', '')),
            'projectTeam' => $this->str($get('project_team', 'projectTeam', '')),
            'authorName' => $this->str($get('author_name', 'authorName', '')),
            'targetPlatform' => $this->str($get('target_platform', 'targetPlatform', '')),
            'introductionBackground' => $this->str($get('introduction_background', 'introductionBackground', '')),
            'systemPurpose' => $this->str($get('system_purpose', 'systemPurpose', '')),
            'specificObjectives' => $this->toValueRows($get('specific_objectives', 'specificObjectives', [])),
            'scopeSummary' => $this->str($get('scope_summary', 'scopeSummary', '')),
            'scopeModules' => $scopeModules,
            'exclusions' => $this->toValueRows($get('exclusions', 'exclusions', [])),
            'architectureDescription' => $this->str($get('architecture_description', 'architectureDescription', '')),
            'lifecycleStates' => $lifecycleStates,
            'generalFunctions' => $this->toValueRows($get('general_functions', 'generalFunctions', [])),
            'userRoles' => $userRoles,
            'functionalRequirements' => $this->normalizeRequirementRows($get('functional_requirements', 'functionalRequirements', []), 'RF'),
            'nonFunctionalRequirements' => $this->normalizeRequirementRows($get('non_functional_requirements', 'nonFunctionalRequirements', []), 'RNF'),
            'businessRules' => $this->normalizeBusinessRules($get('business_rules', 'businessRules', [])),
            'technicalAnnexEntities' => $technicalAnnex,
        ];

        $this->validateOrFail($data, [
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:220'],
            'version' => ['required', 'string', 'max:20'],
            'issueDate' => ['required', 'date_format:Y-m-d'],
            'organization' => ['required', 'string', 'max:180'],
            'responsibleArea' => ['required', 'string', 'max:150'],
            'sourceDocumentLabel' => ['nullable', 'string', 'max:200'],
            'projectTeam' => ['nullable', 'string', 'max:255'],
            'authorName' => ['nullable', 'string', 'max:180'],
            'targetPlatform' => ['nullable', 'string', 'max:255'],
            'introductionBackground' => ['nullable', 'string', 'max:50000'],
            'systemPurpose' => ['nullable', 'string', 'max:10000'],
            'specificObjectives' => ['nullable', 'array'],
            'specificObjectives.*.value' => ['nullable', 'string', 'max:500'],
            'scopeSummary' => ['nullable', 'string', 'max:20000'],
            'scopeModules' => ['nullable', 'array'],
            'scopeModules.*.module' => ['nullable', 'string', 'max:120'],
            'scopeModules.*.scope_description' => ['nullable', 'string', 'max:2000'],
            'exclusions' => ['nullable', 'array'],
            'exclusions.*.value' => ['nullable', 'string', 'max:500'],
            'architectureDescription' => ['nullable', 'string', 'max:50000'],
            'lifecycleStates' => ['nullable', 'array'],
            'lifecycleStates.*.state' => ['nullable', 'string', 'max:120'],
            'lifecycleStates.*.responsible' => ['nullable', 'string', 'max:180'],
            'lifecycleStates.*.description' => ['nullable', 'string', 'max:2000'],
            'generalFunctions' => ['nullable', 'array'],
            'generalFunctions.*.value' => ['nullable', 'string', 'max:500'],
            'userRoles' => ['nullable', 'array'],
            'userRoles.*.role_name' => ['nullable', 'string', 'max:120'],
            'userRoles.*.scope_route' => ['nullable', 'string', 'max:180'],
            'userRoles.*.responsibilities' => ['nullable', 'string', 'max:2000'],
            'functionalRequirements' => ['required', 'array', 'min:1'],
            'functionalRequirements.*.code' => ['nullable', 'string', 'max:20'],
            'functionalRequirements.*.name' => ['nullable', 'string', 'max:180'],
            'functionalRequirements.*.description' => ['nullable', 'string', 'max:5000'],
            'functionalRequirements.*.priority' => ['nullable', 'string', Rule::in(array_keys(SoftwareRequirementSpec::priorities()))],
            'nonFunctionalRequirements' => ['nullable', 'array'],
            'nonFunctionalRequirements.*.code' => ['nullable', 'string', 'max:20'],
            'nonFunctionalRequirements.*.name' => ['nullable', 'string', 'max:180'],
            'nonFunctionalRequirements.*.description' => ['nullable', 'string', 'max:5000'],
            'nonFunctionalRequirements.*.priority' => ['nullable', 'string', Rule::in(array_keys(SoftwareRequirementSpec::priorities()))],
            'businessRules' => ['nullable', 'array'],
            'businessRules.*.code' => ['nullable', 'string', 'max:20'],
            'businessRules.*.name' => ['nullable', 'string', 'max:180'],
            'businessRules.*.definition' => ['nullable', 'string', 'max:5000'],
            'technicalAnnexEntities' => ['nullable', 'array'],
            'technicalAnnexEntities.*.entity' => ['nullable', 'string', 'max:120'],
            'technicalAnnexEntities.*.attributes' => ['nullable', 'string', 'max:2000'],
            'technicalAnnexEntities.*.function' => ['nullable', 'string', 'max:2000'],
        ], [
            'title.required' => 'El título del documento ERS es obligatorio.',
            'title.max' => 'El título del documento ERS no puede superar los 200 caracteres.',
            'version.required' => 'La versión del documento ERS es obligatoria.',
            'version.max' => 'La versión del documento ERS no puede superar los 20 caracteres.',
            'issueDate.required' => 'La fecha de emisión del documento ERS es obligatoria.',
            'issueDate.date_format' => 'La fecha de emisión no tiene un formato válido.',
            'organization.max' => 'La organización no puede superar los 180 caracteres.',
            'responsibleArea.max' => 'El área responsable no puede superar los 150 caracteres.',
            'functionalRequirements.required' => 'La IA no generó requisitos funcionales para el documento ERS.',
            'functionalRequirements.min' => 'La IA no generó requisitos funcionales para el documento ERS.',
            'functionalRequirements.*.priority.in' => 'La prioridad de un requisito funcional no es válida.',
            'nonFunctionalRequirements.*.priority.in' => 'La prioridad de un requisito no funcional no es válida.',
        ]);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeImprovements(array $raw): array
    {
        $data = [
            'title' => $this->str($raw['title'] ?? ''),
            'priority' => $this->normalizeLowMediumHigh($this->str($raw['priority'] ?? ''), ImprovementSuggestion::PRIORITY_MEDIUM),
            'description' => $this->str($raw['description'] ?? ''),
            'expectedBenefit' => $this->str($raw['expected_benefit'] ?? $raw['expectedBenefit'] ?? ''),
            'adminNotes' => $this->str($raw['admin_notes'] ?? $raw['adminNotes'] ?? ''),
        ];

        $this->validateOrFail($data, [
            'title' => ['required', 'string', 'max:180'],
            'priority' => ['required', 'string', Rule::in(array_keys(ImprovementSuggestion::priorities()))],
            'description' => ['required', 'string', 'max:10000'],
            'expectedBenefit' => ['nullable', 'string', 'max:10000'],
            'adminNotes' => ['nullable', 'string', 'max:20000'],
        ], [
            'title.required' => 'El título de la propuesta de mejora es obligatorio.',
            'title.max' => 'El título de la propuesta no puede superar los 180 caracteres.',
            'priority.in' => 'La prioridad de la propuesta no es válida.',
            'description.required' => 'La descripción de la propuesta es obligatoria.',
            'description.max' => 'La descripción no puede superar los 10000 caracteres.',
            'expectedBenefit.max' => 'El beneficio esperado no puede superar los 10000 caracteres.',
            'adminNotes.max' => 'Las notas de revisión no pueden superar los 20000 caracteres.',
        ]);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createProjectRecord(array $data, int $userId): array
    {
        $project = Project::query()->create([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'status' => $data['status'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'color' => $data['color'],
            'created_by' => $userId,
        ]);

        return [
            'module' => self::MODULE_PROJECTS,
            'label' => 'Proyecto «'.$project->name.'» ('.$project->code.')',
            'code' => (string) $project->code,
            'record_url' => route('projects.index', ['search' => $project->code]),
            'pdf_url' => route('project-report.generate', ['project' => $project]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createTaskRecord(array $data, Project $project, int $userId): array
    {
        $code = trim((string) ($data['code'] ?? ''));

        if ($code === '') {
            $code = $this->generateTaskCode($project);
        }

        $this->validateOrFail(
            ['code' => $code],
            ['code' => ['required', 'string', 'max:25', Rule::unique('tasks', 'code')->whereNull('deleted_at')]],
            ['code.unique' => 'Ya existe una tarea con ese código.'],
        );

        $task = Task::query()->create([
            'project_id' => $project->id,
            'code' => $code,
            'title' => $data['title'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'priority' => $data['priority'],
            'status' => $data['status'],
            'due_date' => $data['dueDate'] !== '' ? $data['dueDate'] : null,
            'created_by' => $userId,
        ]);

        return [
            'module' => self::MODULE_TASKS,
            'label' => 'Tarea '.$task->code.' — '.$task->title,
            'code' => (string) $task->code,
            'record_url' => route('tasks.index', ['search' => $task->code]),
            'pdf_url' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createDailyLogRecord(array $data, ?Project $project, int $userId): array
    {
        $validator = Validator::make(
            ['formDate' => $data['formDate']],
            ['formDate' => [Rule::unique('daily_logs', 'date')->where(fn ($query) => $query->where('user_id', $userId))]],
            ['formDate.unique' => 'Ya existe un registro diario para esa fecha.'],
        );

        if ($validator->fails()) {
            throw new AiException((string) $validator->errors()->first());
        }

        $log = DB::transaction(function () use ($data, $project, $userId): DailyLog {
            $log = DailyLog::query()->create([
                'user_id' => $userId,
                'date' => $data['formDate'],
                'yesterday_summary' => $data['yesterdaySummary'] !== '' ? $data['yesterdaySummary'] : null,
                'today_plan' => $data['todayPlan'] !== '' ? $data['todayPlan'] : null,
                'impediments' => $data['impediments'] !== '' ? $data['impediments'] : null,
                'is_non_working_day' => $data['isNonWorkingDay'],
                'non_working_reason' => $data['isNonWorkingDay'] && $data['nonWorkingReason'] !== ''
                    ? $data['nonWorkingReason']
                    : null,
            ]);

            if (! $data['isNonWorkingDay']) {
                foreach ($data['items'] as $item) {
                    $projectId = is_numeric($item['project_id'] ?? null)
                        ? (int) $item['project_id']
                        : $project?->id;

                    $log->items()->create([
                        'project_id' => $projectId,
                        'task_id' => null,
                        'start_time' => filled($item['start_time'] ?? null) ? (string) $item['start_time'] : null,
                        'end_time' => filled($item['end_time'] ?? null) ? (string) $item['end_time'] : null,
                        'minutes' => (int) $item['minutes'],
                        'activity' => $item['activity'],
                    ]);
                }
            }

            return $log->load('items');
        });

        $date = $log->date?->toDateString() ?? $data['formDate'];

        return [
            'module' => self::MODULE_DAILY_LOGS,
            'label' => 'Registro diario del '.Carbon::parse($date)->format('d/m/Y'),
            'code' => null,
            'record_url' => route('daily-logs.index'),
            'pdf_url' => route('daily-logs-report.generate', ['start_date' => $date, 'end_date' => $date]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createMeetingMinuteRecord(array $data, ?Project $project, int $userId): array
    {
        $attendees = array_map(
            static fn (array $row): array => [
                'name' => (string) $row['name'],
                'role' => filled($row['role'] ?? null) ? (string) $row['role'] : null,
            ],
            $data['attendees'],
        );

        $actionItems = array_map(
            static fn (array $row): array => [
                'description' => (string) $row['description'],
                'responsible' => filled($row['responsible'] ?? null) ? (string) $row['responsible'] : null,
                'due_date' => filled($row['due_date'] ?? null) ? (string) $row['due_date'] : null,
                'converted_task_id' => null,
            ],
            $data['actionItems'],
        );

        $minute = MeetingMinute::query()->create([
            'code' => MeetingMinute::nextSuggestedCode(),
            'project_id' => $project?->id,
            'title' => $data['title'],
            'meeting_date' => $data['meetingDate'],
            'start_time' => $data['startTime'],
            'end_time' => $data['endTime'],
            'location_or_link' => $data['locationOrLink'] !== '' ? $data['locationOrLink'] : null,
            'attendees' => $attendees !== [] ? $attendees : null,
            'agenda' => $data['agenda'] !== '' ? $data['agenda'] : null,
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
            'agreements' => $data['agreements'] !== '' ? $data['agreements'] : null,
            'action_items' => $actionItems !== [] ? $actionItems : null,
            'created_by' => $userId,
        ]);

        return [
            'module' => self::MODULE_MEETING_MINUTES,
            'label' => 'Acta de reunión «'.$minute->code.'» — '.$minute->title,
            'code' => (string) $minute->code,
            'record_url' => route('meeting-minutes.index', ['search' => $minute->code]),
            'pdf_url' => route('meeting-minute.generate', ['minute' => $minute]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createDeliveryActRecord(array $data, Project $project, int $userId, ?string $userName): array
    {
        $deliverables = array_map(
            static fn (array $row): array => [
                'name' => (string) $row['name'],
                'type' => filled($row['type'] ?? null) ? (string) $row['type'] : null,
                'notes' => filled($row['notes'] ?? null) ? (string) $row['notes'] : null,
            ],
            $data['deliverables'],
        );

        $deliveredBy = $data['deliveredBy'] ?? ($userName !== null && trim($userName) !== '' ? trim($userName) : null);

        $act = DeliveryAct::query()->create([
            'code' => DeliveryAct::nextSuggestedCode(),
            'project_id' => $project->id,
            'title' => $data['title'],
            'delivery_date' => $data['deliveryDate'],
            'version_or_milestone' => $data['versionOrMilestone'],
            'status' => $data['status'],
            'delivered_by' => $deliveredBy,
            'received_by' => $data['receivedBy'],
            'summary' => $data['summary'] !== '' ? $data['summary'] : null,
            'deliverables' => $deliverables !== [] ? $deliverables : null,
            'acceptance_criteria' => $data['acceptanceCriteria'] !== '' ? $data['acceptanceCriteria'] : null,
            'observations' => $data['observations'] !== '' ? $data['observations'] : null,
            'created_by' => $userId,
        ]);

        return [
            'module' => self::MODULE_DELIVERY_ACTS,
            'label' => 'Acta de entrega «'.$act->code.'» — '.$act->title,
            'code' => (string) $act->code,
            'record_url' => route('delivery-acts.index', ['search' => $act->code]),
            'pdf_url' => route('delivery-act.generate', ['deliveryAct' => $act]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createRequirementSpecRecord(array $data, Project $project, int $userId, ?string $userName): array
    {
        $authorName = $data['authorName'] !== ''
            ? $data['authorName']
            : ($userName !== null && trim($userName) !== '' ? trim($userName) : null);

        $spec = SoftwareRequirementSpec::query()->create([
            'code' => SoftwareRequirementSpec::nextSuggestedCode(),
            'project_id' => $project->id,
            'source_meeting_minute_id' => null,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] !== '' ? $data['subtitle'] : null,
            'version' => $data['version'],
            'status' => SoftwareRequirementSpec::STATUS_DRAFT,
            'issue_date' => $data['issueDate'],
            'organization' => $data['organization'],
            'responsible_area' => $data['responsibleArea'],
            'source_document_label' => $data['sourceDocumentLabel'] !== '' ? $data['sourceDocumentLabel'] : null,
            'project_team' => $data['projectTeam'] !== '' ? $data['projectTeam'] : null,
            'author_name' => $authorName,
            'target_platform' => $data['targetPlatform'] !== '' ? $data['targetPlatform'] : null,
            'introduction_background' => $data['introductionBackground'] !== '' ? $data['introductionBackground'] : null,
            'system_purpose' => $data['systemPurpose'] !== '' ? $data['systemPurpose'] : null,
            'specific_objectives' => $this->stringList($data['specificObjectives']),
            'scope_summary' => $data['scopeSummary'] !== '' ? $data['scopeSummary'] : null,
            'scope_modules' => $this->nullableRows($data['scopeModules'], ['module', 'scope_description']),
            'exclusions' => $this->stringList($data['exclusions']),
            'architecture_description' => $data['architectureDescription'] !== '' ? $data['architectureDescription'] : null,
            'lifecycle_states' => $this->nullableRows($data['lifecycleStates'], ['state', 'responsible', 'description']),
            'general_functions' => $this->stringList($data['generalFunctions']),
            'user_roles' => $this->nullableRows($data['userRoles'], ['role_name', 'scope_route', 'responsibilities']),
            'functional_requirements' => $this->nullableRows($data['functionalRequirements'], ['code', 'name', 'description', 'priority']),
            'non_functional_requirements' => $this->nullableRows($data['nonFunctionalRequirements'], ['code', 'name', 'description', 'priority']),
            'business_rules' => $this->nullableRows($data['businessRules'], ['code', 'name', 'definition']),
            'technical_annex_entities' => $this->nullableRows($data['technicalAnnexEntities'], ['entity', 'attributes', 'function']),
            'created_by' => $userId,
        ]);

        return [
            'module' => self::MODULE_REQUIREMENTS_SPECS,
            'label' => 'ERS '.$spec->code.' '.$spec->version.' — '.$spec->title,
            'code' => (string) $spec->code,
            'record_url' => route('requirements-specs.index', ['search' => $spec->code]),
            'pdf_url' => route('requirement-spec.generate', ['softwareRequirementSpec' => $spec]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{module: string, label: string, code: ?string, record_url: string, pdf_url: ?string}
     */
    private function createImprovementRecord(array $data, Project $project, int $userId): array
    {
        $suggestion = ImprovementSuggestion::query()->create([
            'project_id' => $project->id,
            'user_id' => $userId,
            'title' => $data['title'],
            'description' => $data['description'],
            'expected_benefit' => $data['expectedBenefit'] !== '' ? $data['expectedBenefit'] : null,
            'priority' => $data['priority'],
            'status' => ImprovementSuggestion::STATUS_PENDING,
            'admin_notes' => $data['adminNotes'] !== '' ? $data['adminNotes'] : null,
        ]);

        return [
            'module' => self::MODULE_IMPROVEMENTS,
            'label' => 'Propuesta de mejora «'.$suggestion->title.'»',
            'code' => null,
            'record_url' => route('improvement-suggestions.index', ['search' => $suggestion->title]),
            'pdf_url' => route('improvements-report.generate', ['search' => $suggestion->title]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, lines: array<int, array{label: string, value: string}>}
     */
    private function previewDailyLog(array $data): array
    {
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $totalMinutes = (int) array_sum(array_map(static fn (array $item): int => (int) ($item['minutes'] ?? 0), $items));
        $activityLines = array_map(static function (array $item): string {
            $start = trim((string) ($item['start_time'] ?? ''));
            $end = trim((string) ($item['end_time'] ?? ''));
            $time = $start !== '' && $end !== '' ? $start.' - '.$end : $start;
            $prefix = $time !== '' ? $time.' · ' : '';

            return $prefix.$item['minutes'].' min · '.$item['activity'];
        }, $items);

        $isNonWorking = (bool) ($data['isNonWorkingDay'] ?? false);

        return [
            'title' => 'Registro diario del '.$this->textOrDash($this->str($data['formDate'] ?? '')),
            'lines' => [
                ['label' => 'Fecha', 'value' => $this->textOrDash($this->str($data['formDate'] ?? ''))],
                ['label' => 'Tipo', 'value' => $isNonWorking ? 'Día no laborado'.($this->str($data['nonWorkingReason'] ?? '') !== '' ? ' — '.$this->str($data['nonWorkingReason']) : '') : 'Jornada laboral'],
                ['label' => 'Actividades', 'value' => $isNonWorking ? 'Sin bloques de actividad' : count($items).' bloque(s) · '.round($totalMinutes / 60, 2).' h'],
                ['label' => 'Detalle', 'value' => $activityLines !== [] ? $this->limitText(implode("\n", $activityLines), 420) : '—'],
                ['label' => 'Resumen de ayer', 'value' => $this->limitText($this->str($data['yesterdaySummary'] ?? ''), 220)],
                ['label' => 'Plan de hoy', 'value' => $this->limitText($this->str($data['todayPlan'] ?? ''), 220)],
                ['label' => 'Impedimentos', 'value' => $this->limitText($this->str($data['impediments'] ?? ''), 220)],
            ],
        ];
    }

    private function resolveProject(?int $projectId, bool $required): Project
    {
        if ($projectId === null) {
            throw new AiException('Selecciona un proyecto asociado antes de guardar.');
        }

        $project = Project::query()->find($projectId);

        if ($project === null) {
            throw new AiException('El proyecto seleccionado no existe o fue eliminado.');
        }

        return $project;
    }

    private function normalizeProjectCode(string $code): string
    {
        $code = Str::upper(trim($code));
        $code = preg_replace('/\s+/', '-', $code) ?? $code;
        $code = preg_replace('/[^A-Z0-9\-_]/', '', $code) ?? $code;
        $code = substr($code, 0, 15);

        if ($code === '' || Project::withTrashed()->where('code', $code)->exists()) {
            $prefix = 'PRY-';
            $max = 0;

            foreach (Project::withTrashed()->where('code', 'like', $prefix.'%')->pluck('code') as $existing) {
                if (preg_match('/^PRY-(\d+)$/', (string) $existing, $matches) === 1) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            do {
                $max++;
                $code = sprintf('%s%03d', $prefix, $max);
            } while (Project::withTrashed()->where('code', $code)->exists());
        }

        return $code;
    }

    private function resolveTaskCode(string $code, ?int $projectId): string
    {
        $code = Str::upper(trim($code));

        if ($code !== '') {
            $candidate = substr($code, 0, 25);

            if (! Task::withTrashed()->where('code', $candidate)->whereNull('deleted_at')->exists()) {
                return $candidate;
            }
        }

        if ($projectId !== null) {
            $project = Project::query()->find($projectId);

            if ($project !== null) {
                return $this->generateTaskCode($project);
            }
        }

        return '';
    }

    private function generateTaskCode(Project $project): string
    {
        $prefix = Str::upper(trim((string) $project->code));
        $prefix = substr($prefix !== '' ? $prefix : 'TAREA', 0, 12);
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';
        $max = 0;

        foreach (Task::withTrashed()->where('code', 'like', $prefix.'-%')->pluck('code') as $code) {
            if (preg_match($pattern, (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        $next = $max + 1;

        do {
            $candidate = substr($prefix.'-'.$next, 0, 25);
            $next++;
        } while (Task::withTrashed()->where('code', $candidate)->exists());

        return $candidate;
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @param  Collection<int, Task>  $tasks
     */
    private function dailyLogsBatchSystemPrompt(?Project $project, Collection $projects, Collection $tasks): string
    {
        $today = Carbon::today();
        $todayLabel = $this->spanishDateLabel($today);
        $currentWeekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $previousWeekStart = $currentWeekStart->copy()->subWeek();
        $formatWeek = function (Carbon $start): string {
            $lines = [];

            for ($offset = 0; $offset < 7; $offset++) {
                $date = $start->copy()->addDays($offset);
                $lines[] = $this->spanishWeekdayName($date).' '.$date->toDateString();
            }

            return implode('; ', $lines);
        };

        $projectLines = $projects
            ->map(static fn (Project $item): string => sprintf('- %s | %s', (string) $item->code, (string) $item->name))
            ->implode("\n");

        if ($projectLines === '') {
            $projectLines = '- (No hay proyectos disponibles; usa project_code null)';
        }

        $taskLines = $tasks
            ->map(static function (Task $task): string {
                $projectCode = $task->relationLoaded('project') && $task->project !== null
                    ? (string) $task->project->code
                    : 'sin proyecto';
                $statusLabel = Task::statuses()[(string) $task->status] ?? (string) $task->status;

                return sprintf(
                    '- %s | Proyecto: %s | %s | Estado actual: %s',
                    (string) $task->code,
                    $projectCode,
                    (string) $task->title,
                    $statusLabel,
                );
            })
            ->implode("\n");

        if ($taskLines === '') {
            $taskLines = '- (No hay tareas disponibles; usa task_code null y no agregues task_status_updates)';
        }

        $projectContext = $this->projectContextLine($project);
        $currentWeek = $formatWeek($currentWeekStart);
        $previousWeek = $formatWeek($previousWeekStart);

        return <<<PROMPT
Eres un asistente experto en seguimiento diario de proyectos. Transforma un resumen narrativo (por ejemplo, el resumen de una semana de trabajo) en una propuesta de registros diarios con actividades, horas, proyectos, tareas y cambios de estado.

Fecha actual: {$todayLabel} ({$today->toDateString()}).
Semana actual: {$currentWeek}.
Semana anterior: {$previousWeek}.
{$projectContext}

Catálogo de proyectos visibles (usa el código exacto en project_code):
{$projectLines}

Catálogo de tareas visibles (usa el código exacto en task_code):
{$taskLines}

Devuelve ÚNICAMENTE un objeto JSON válido con este esquema exacto, sin texto adicional y sin bloques markdown:
{
  "days": [
    {
      "date": "YYYY-MM-DD",
      "is_non_working_day": false,
      "non_working_reason": null,
      "summary": "Resumen breve de lo realizado ese día",
      "next_plan": "Plan para el siguiente día si se menciona o null",
      "impediments": "Impedimentos si se mencionan o null",
      "items": [
        {
          "project_code": "Código del catálogo o null",
          "task_code": "Código del catálogo o null",
          "task_title": "Título de la tarea si existe o null",
          "start_time": "HH:MM o null",
          "end_time": "HH:MM o null",
          "minutes": 120,
          "activity": "Descripción concreta de lo realizado"
        }
      ]
    }
  ],
  "task_status_updates": [
    {
      "task_code": "Código del catálogo",
      "task_title": "Título de la tarea",
      "status": "pending | in_progress | done",
      "note": "Motivo breve del cambio de estado"
    }
  ]
}

Reglas obligatorias:
- Agrupa la narración por día calendario. Si se mencionan días de la semana, usa las fechas de la semana actual si ya ocurrieron o las de la semana anterior si el texto habla de "la semana pasada"; si hay ambigüedad, usa la fecha más coherente con el contexto. No inventes días que no se mencionen.
- Usa fechas YYYY-MM-DD y horas HH:MM en formato de 24 horas.
- Cada día laboral debe incluir al menos un bloque en "items" con "activity" y "minutes" mayor que 0. Si un día tiene varios proyectos o tareas, crea un bloque distinto por actividad.
- "minutes" es la duración en minutos (por ejemplo, 2 horas = 120). Si indicas start_time y end_time, minutes debe coincidir con esa diferencia. Si el usuario da horas totales sin horario, reparte los minutos entre los bloques correspondientes o ajusta el total indicado.
- Ningún día puede superar 480 minutos (8 horas) trabajadas. La suma de todos sus bloques debe cumplir ese límite aunque el usuario mencione varias actividades o proyectos durante el mismo día.
- Usa bloques razonables, normalmente de 15 minutos o más, y distribuye el tiempo según la complejidad aparente: una tarea compleja recibe más tiempo que una actividad simple, sin inventar bloques de 5 minutos o asignaciones desproporcionadas.
- Asigna horarios secuenciales dentro del rango 07:00–17:00, empezando en 07:00 cuando haya trabajo. No superpongas bloques ni generes horas fuera de ese rango; puedes reservar la franja aproximada 12:00–14:00 como descanso cuando la jornada lo permita.
- Si el usuario no indica horas para una actividad laboral, asigna una duración estimada razonable (mínimo 15 minutos) para que el día quede completo.
- Asigna "project_code" y "task_code" solo si aparecen en los catálogos. Si una tarea mencionada no existe en el catálogo, deja "task_code": null y describe el trabajo en "activity"; no inventes códigos ni IDs.
- Para actividades no ligadas a una tarea (por ejemplo reuniones, capacitaciones o coordinación), usa "task_code": null y conserva el proyecto si se identifica o déjalo null. Aun así deben tener "activity" y "minutes".
- Si el usuario pide "todas las tareas" (o expresiones equivalentes como "todos los pendientes", "cada una de las tareas" o "las tareas en su totalidad") de un proyecto, no elijas una muestra ni las más representativas: incluye TODAS las tareas de ese proyecto que aparecen en el catálogo, una por cada tarea, sin omitir ninguna ni resumirlas en un solo bloque. Respeta el proyecto y los días concretos indicados para cada una (por ejemplo "solo el lunes" o "de lunes a martes"): asígnalas únicamente a esos días y repártelas entre ellos si son varios; si indica horas diarias para ese proyecto, ajusta la suma de minutos de sus bloques en cada día a ese total. Si indica que fueron todas cada día, inclúyelas en cada día. En "task_status_updates" registra todas las tareas de ese proyecto cuyo estado cambie (por ejemplo a "done" si dice que las completó, realizó, terminó o dejó completadas).
- "summary" debe resumir brevemente lo realizado en ese día; "next_plan" e "impediments" solo si el usuario los menciona (si no, null).
- Si un día es festivo o no laborado, usa "is_non_working_day": true, completa "non_working_reason" y deja "items": [].
- En "task_status_updates" incluye solo tareas existentes del catálogo cuyo estado cambie según lo narrado: "completada/completé/terminé" => done; "avancé/seguí/en progreso" => in_progress; "pendiente/reabierta" => pending. Usa el estado final y no incluyas tareas sin cambio de estado ni tareas inventadas.
- No agregues explicaciones, comentarios ni texto fuera del JSON.
PROMPT;
    }

    private function spanishWeekdayName(Carbon $date): string
    {
        $days = [
            0 => 'domingo',
            1 => 'lunes',
            2 => 'martes',
            3 => 'miércoles',
            4 => 'jueves',
            5 => 'viernes',
            6 => 'sábado',
        ];

        return $days[$date->dayOfWeek] ?? '';
    }

    private function spanishDateLabel(Carbon $date): string
    {
        $months = [
            1 => 'enero',
            2 => 'febrero',
            3 => 'marzo',
            4 => 'abril',
            5 => 'mayo',
            6 => 'junio',
            7 => 'julio',
            8 => 'agosto',
            9 => 'septiembre',
            10 => 'octubre',
            11 => 'noviembre',
            12 => 'diciembre',
        ];

        return sprintf(
            '%s %d de %s de %d',
            $this->spanishWeekdayName($date),
            $date->day,
            $months[$date->month] ?? '',
            $date->year,
        );
    }

    private function taskBatchSystemPrompt(Project $project, ?SoftwareRequirementSpec $requirementSpec): string
    {
        $today = Carbon::today()->toDateString();
        $projectContext = $this->projectContextLine($project);
        $ersRules = $requirementSpec !== null
            ? "- El ERS seleccionado contiene requisitos funcionales y no funcionales. Debes devolver exactamente una tarea por cada requisito listado, sin omitir ninguno.\n"
                ."- En las tareas de requisitos usa requirement_type exactamente como \"functional\" o \"non_functional\" y requirement_code con el código exacto del requisito (por ejemplo \"RF-01\" o \"RNF-01\").\n"
                ."- Además de las tareas de requisitos, agrega las tareas adicionales necesarias para cumplir la solicitud del usuario y completar el proyecto (por ejemplo análisis, configuración, pruebas o despliegue), sin duplicar tareas de requisitos.\n"
                .'- Para las tareas adicionales que no correspondan a un requisito usa requirement_type: null y requirement_code: null.'
            : "- No hay un ERS seleccionado. Genera todas las tareas independientes que sean necesarias según la solicitud y el contexto.\n"
                .'- Usa requirement_type: null y requirement_code: null en todas las tareas.';

        return <<<PROMPT
Eres un asistente experto en planificación de proyectos de software. Debes preparar una propuesta de VARIAS tareas para el proyecto indicado en el sistema interno de gestión y seguimiento de proyectos.

Fecha actual: {$today}.
{$projectContext}

Devuelve ÚNICAMENTE un objeto JSON válido con este esquema exacto, sin texto adicional, sin bloques markdown y sin campos extra:
{
  "tasks": [
    {
      "title": "Título breve de la tarea",
      "description": "Descripción detallada de la tarea o null",
      "priority": "high | medium | low",
      "status": "pending | in_progress | done",
      "due_date": "YYYY-MM-DD o null",
      "requirement_type": "functional | non_functional | null",
      "requirement_code": "RF-01 o null"
    }
  ]
}

Reglas obligatorias:
- Usa textos en español para title y description.
- priority debe ser high (Alta), medium (Media) o low (Baja).
- status debe ser pending (Pendiente), in_progress (En progreso) o done (Completada). Para tareas nuevas usa pending salvo que el usuario indique otro estado.
- due_date debe estar en formato YYYY-MM-DD o null si no se indicó fecha.
- No inventes códigos internos de tareas ni project_id; el sistema los asigna.
- No repitas tareas ni requisitos.
{$ersRules}
- Devuelve al menos una tarea en el arreglo "tasks".
PROMPT;
    }

    private function requirementSpecContext(SoftwareRequirementSpec $spec): string
    {
        $lines = [
            sprintf('Documento ERS: %s %s — %s', $spec->code, $spec->version, $spec->title),
        ];

        if (filled($spec->system_purpose)) {
            $lines[] = 'Propósito del sistema: '.Str::limit(trim((string) $spec->system_purpose), 700, '');
        }

        if (filled($spec->scope_summary)) {
            $lines[] = 'Resumen del alcance: '.Str::limit(trim((string) $spec->scope_summary), 1000, '');
        }

        $scopeModules = is_array($spec->scope_modules) ? $spec->scope_modules : [];
        $moduleLines = [];

        foreach ($scopeModules as $module) {
            if (! is_array($module)) {
                continue;
            }

            $name = trim((string) ($module['module'] ?? ''));

            if ($name === '') {
                continue;
            }

            $description = trim((string) ($module['scope_description'] ?? ''));
            $description = preg_replace('/\s+/', ' ', $description) ?? $description;
            $moduleLines[] = '- '.$name.($description !== '' ? ': '.Str::limit($description, 300, '') : '');
        }

        if ($moduleLines !== []) {
            $lines[] = "Módulos de alcance:\n".implode("\n", $moduleLines);
        }

        $requirementFields = [
            ['label' => 'Requisitos funcionales', 'field' => 'functional_requirements'],
            ['label' => 'Requisitos no funcionales', 'field' => 'non_functional_requirements'],
        ];

        foreach ($requirementFields as $config) {
            $rows = is_array($spec->{$config['field']}) ? $spec->{$config['field']} : [];
            $lines[] = $config['label'].' ('.count($rows).'):';

            if ($rows === []) {
                $lines[] = '- (sin requisitos)';

                continue;
            }

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $code = trim((string) ($row['code'] ?? ''));

                if ($code === '') {
                    continue;
                }

                $name = trim((string) ($row['name'] ?? ''));
                $priority = trim((string) ($row['priority'] ?? ''));
                $description = trim((string) ($row['description'] ?? ''));
                $description = preg_replace('/\s+/', ' ', $description) ?? $description;
                $line = '- '.$code;

                if ($name !== '') {
                    $line .= ' | '.$name;
                }

                if ($priority !== '') {
                    $line .= ' | Prioridad: '.$priority;
                }

                if ($description !== '') {
                    $line .= ' | '.Str::limit($description, 500, '');
                }

                $lines[] = $line;
            }
        }

        $businessRules = is_array($spec->business_rules) ? $spec->business_rules : [];
        $ruleLines = [];

        foreach ($businessRules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $code = trim((string) ($rule['code'] ?? ''));
            $name = trim((string) ($rule['name'] ?? ''));
            $definition = trim((string) ($rule['definition'] ?? ''));

            if ($code === '' && $name === '' && $definition === '') {
                continue;
            }

            $definition = preg_replace('/\s+/', ' ', $definition) ?? $definition;
            $ruleLines[] = '- '.trim(
                $code
                .($name !== '' ? ' | '.$name : '')
                .($definition !== '' ? ' | '.Str::limit($definition, 300, '') : ''),
            );
        }

        if ($ruleLines !== []) {
            $lines[] = "Reglas de negocio (contexto para tareas adicionales):\n".implode("\n", $ruleLines);
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractGeneratedTasks(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        if (array_is_list($payload)) {
            return array_values(array_filter($payload, 'is_array'));
        }

        foreach (['tasks', 'tareas', 'items', 'data', 'result'] as $key) {
            if (! array_key_exists($key, $payload) || ! is_array($payload[$key])) {
                continue;
            }

            $candidate = $payload[$key];

            if ($candidate === []) {
                return [];
            }

            if (array_is_list($candidate)) {
                return array_values(array_filter($candidate, 'is_array'));
            }

            if (isset($candidate['title']) || isset($candidate['titulo'])) {
                return [$candidate];
            }

            $nested = $this->extractGeneratedTasks($candidate);

            if ($nested !== []) {
                return $nested;
            }
        }

        if (isset($payload['title']) || isset($payload['titulo'])) {
            return [$payload];
        }

        return [];
    }

    /**
     * @return array<int, array{type: string, code: string, name: string, description: string, priority: string}>
     */
    private function requirementRows(?SoftwareRequirementSpec $spec): array
    {
        if ($spec === null) {
            return [];
        }

        $rows = [];
        $seen = [];
        $fields = [
            Task::REQUIREMENT_TYPE_FUNCTIONAL => 'functional_requirements',
            Task::REQUIREMENT_TYPE_NON_FUNCTIONAL => 'non_functional_requirements',
        ];

        foreach ($fields as $type => $field) {
            $items = $spec->{$field};

            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $code = trim((string) ($item['code'] ?? ''));

                if ($code === '') {
                    continue;
                }

                $key = $type.'|'.Str::upper($code);

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $rows[] = [
                    'type' => $type,
                    'code' => $code,
                    'name' => trim((string) ($item['name'] ?? '')),
                    'description' => trim((string) ($item['description'] ?? '')),
                    'priority' => trim((string) ($item['priority'] ?? '')),
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array{by_type_code: array<string, array{spec_id: int, type: string, code: string, name: string, priority: string}>, by_code: array<string, array{spec_id: int, type: string, code: string, name: string, priority: string}>}
     */
    private function requirementLookup(?SoftwareRequirementSpec $spec): array
    {
        $byTypeCode = [];
        $byCode = [];

        if ($spec === null) {
            return ['by_type_code' => $byTypeCode, 'by_code' => $byCode];
        }

        foreach ($this->requirementRows($spec) as $row) {
            $entry = [
                'spec_id' => (int) $spec->id,
                'type' => $row['type'],
                'code' => $row['code'],
                'name' => $row['name'],
                'priority' => $row['priority'],
            ];
            $codeUpper = Str::upper($row['code']);
            $byTypeCode[$row['type'].'|'.$codeUpper] = $entry;
            $byCode[$codeUpper] ??= $entry;
        }

        return ['by_type_code' => $byTypeCode, 'by_code' => $byCode];
    }

    private function normalizeRequirementType(string $value): ?string
    {
        return match (mb_strtolower(trim($value))) {
            'functional', 'funcional', 'rf', 'requisito funcional', 'requisito_funcional' => Task::REQUIREMENT_TYPE_FUNCTIONAL,
            'non_functional', 'non-functional', 'non functional', 'no funcional', 'no_funcional', 'no-funcional', 'rnf', 'requisito no funcional' => Task::REQUIREMENT_TYPE_NON_FUNCTIONAL,
            default => null,
        };
    }

    private function normalizeTaskStatusValue(mixed $value): string
    {
        return match (mb_strtolower(trim($this->str($value)))) {
            'pendiente', 'pending', 'por hacer', 'to do', 'todo', 'open', 'abierta', 'nueva' => Task::STATUS_PENDING,
            'en progreso', 'en_progreso', 'in_progress', 'in-progress', 'progress', 'en curso', 'progreso' => Task::STATUS_IN_PROGRESS,
            'en revisión', 'en_revision', 'en_revisión', 'revisión', 'revision', 'review', 'en review' => Task::STATUS_IN_PROGRESS,
            'completada', 'completado', 'done', 'completed', 'finalizada', 'finalizado' => Task::STATUS_DONE,
            default => Task::STATUS_PENDING,
        };
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array{by_type_code: array<string, array{spec_id: int, type: string, code: string, name: string, priority: string}>, by_code: array<string, array{spec_id: int, type: string, code: string, name: string, priority: string}>}  $lookup
     * @return array{title: string, description: string, priority: string, status: string, dueDate: string, requirement_spec_id: ?int, requirement_type: ?string, requirement_code: ?string, requirement_name: ?string, source: string}|null
     */
    private function normalizeGeneratedTaskProposal(array $raw, ?SoftwareRequirementSpec $spec, array $lookup): ?array
    {
        $title = trim((string) ($raw['title'] ?? $raw['titulo'] ?? $raw['name'] ?? ''));

        if ($title === '') {
            return null;
        }

        $title = Str::limit($title, 180, '');
        $description = $this->str($raw['description'] ?? $raw['descripcion'] ?? '');
        $description = $description !== '' ? Str::limit($description, 5000, '') : '';
        $dueDate = $this->dateVal($raw['due_date'] ?? $raw['dueDate'] ?? $raw['fecha_limite'] ?? null) ?? '';

        if ($dueDate !== '' && ! $this->isValidDateString($dueDate)) {
            $dueDate = '';
        }

        $requirement = null;
        $rawCode = $this->str($raw['requirement_code'] ?? $raw['requirementCode'] ?? $raw['codigo_requisito'] ?? '');
        $rawType = $this->str($raw['requirement_type'] ?? $raw['requirementType'] ?? $raw['tipo_requisito'] ?? '');

        if ($spec !== null && $rawCode !== '') {
            $codeUpper = Str::upper($rawCode);
            $normalizedType = $this->normalizeRequirementType($rawType);
            $candidate = $normalizedType !== null
                ? ($lookup['by_type_code'][$normalizedType.'|'.$codeUpper] ?? null)
                : null;

            if ($candidate === null) {
                $candidate = $lookup['by_code'][$codeUpper] ?? null;
            }

            $requirement = $candidate;
        }

        $defaultPriority = $requirement !== null && $requirement['priority'] !== ''
            ? $this->normalizeLowMediumHigh($requirement['priority'], Task::PRIORITY_MEDIUM)
            : Task::PRIORITY_MEDIUM;
        $priority = $this->normalizeLowMediumHigh(
            $this->str($raw['priority'] ?? $raw['prioridad'] ?? ''),
            $defaultPriority,
        );
        $status = $this->normalizeTaskStatusValue($raw['status'] ?? $raw['estado'] ?? Task::STATUS_PENDING);

        return [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'dueDate' => $dueDate,
            'requirement_spec_id' => $requirement['spec_id'] ?? null,
            'requirement_type' => $requirement['type'] ?? null,
            'requirement_code' => $requirement['code'] ?? null,
            'requirement_name' => $requirement['name'] ?? null,
            'source' => 'ai',
        ];
    }

    /**
     * @param  array{type: string, code: string, name: string, description: string, priority: string}  $row
     * @return array{title: string, description: string, priority: string, status: string, dueDate: string, requirement_spec_id: int, requirement_type: string, requirement_code: string, requirement_name: string, source: string}
     */
    private function buildRequirementTaskProposal(SoftwareRequirementSpec $spec, array $row): array
    {
        $title = $row['name'] !== ''
            ? sprintf('Implementar %s: %s', $row['code'], $row['name'])
            : sprintf('Implementar requisito %s', $row['code']);
        $description = $row['description'];

        if ($description === '') {
            $description = sprintf(
                'Tarea correspondiente al requisito %s del ERS %s %s.',
                $row['code'],
                $spec->code,
                $spec->version,
            );
        }

        return [
            'title' => Str::limit($title, 180, ''),
            'description' => Str::limit($description, 5000, ''),
            'priority' => $this->normalizeLowMediumHigh($row['priority'], Task::PRIORITY_MEDIUM),
            'status' => Task::STATUS_PENDING,
            'dueDate' => '',
            'requirement_spec_id' => (int) $spec->id,
            'requirement_type' => $row['type'],
            'requirement_code' => $row['code'],
            'requirement_name' => $row['name'],
            'source' => 'ers',
        ];
    }

    private function isValidDateString(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /**
     * @param  array<string, mixed>  $proposal
     * @return array{title: string, description: string, priority: string, status: string, dueDate: string, requirement_spec_id: ?int, requirement_type: ?string, requirement_code: ?string}
     */
    private function normalizeTaskProposalForCreation(array $proposal, Project $project): array
    {
        $title = $this->str($proposal['title'] ?? '');
        $description = $this->str($proposal['description'] ?? '');
        $priority = $this->str($proposal['priority'] ?? '');
        $status = $this->str($proposal['status'] ?? '');
        $dueDate = $this->str($proposal['dueDate'] ?? $proposal['due_date'] ?? '');

        $this->validateOrFail([
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'priority' => $priority,
            'status' => $status,
            'dueDate' => $dueDate !== '' ? $dueDate : null,
        ], [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', 'string', Rule::in(array_keys(Task::priorities()))],
            'status' => ['required', 'string', Rule::in(array_keys(Task::statuses()))],
            'dueDate' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'title.required' => 'Todas las tareas propuestas deben tener un título.',
            'title.max' => 'El título de una tarea propuesta no puede superar los 180 caracteres.',
            'description.max' => 'La descripción de una tarea propuesta no puede superar los 5000 caracteres.',
            'priority.in' => 'La prioridad de una tarea propuesta no es válida.',
            'status.in' => 'El estado de una tarea propuesta no es válido.',
            'dueDate.date_format' => 'La fecha límite de una tarea propuesta no tiene un formato válido.',
        ]);

        $requirementSpecId = null;
        $requirementType = null;
        $requirementCode = null;
        $rawSpecId = $proposal['requirement_spec_id'] ?? null;
        $rawType = $this->str($proposal['requirement_type'] ?? '');
        $rawCode = $this->str($proposal['requirement_code'] ?? '');

        if (filled($rawSpecId) || $rawType !== '' || $rawCode !== '') {
            $specId = is_numeric($rawSpecId) ? (int) $rawSpecId : 0;
            $type = $this->normalizeRequirementType($rawType);
            $spec = $specId > 0
                ? RecordVisibility::apply(SoftwareRequirementSpec::query())
                    ->where('project_id', $project->id)
                    ->find($specId)
                : null;
            $lookup = $this->requirementLookup($spec);
            $entry = $spec !== null && $type !== null && $rawCode !== ''
                ? ($lookup['by_type_code'][$type.'|'.Str::upper($rawCode)] ?? null)
                : null;

            if ($entry === null) {
                throw new AiException('Una de las tareas tiene un requisito asociado que ya no está disponible en el ERS del proyecto. Vuelve a generar la propuesta.');
            }

            $requirementSpecId = $entry['spec_id'];
            $requirementType = $entry['type'];
            $requirementCode = $entry['code'];
        }

        return [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'dueDate' => $dueDate,
            'requirement_spec_id' => $requirementSpecId,
            'requirement_type' => $requirementType,
            'requirement_code' => $requirementCode,
        ];
    }

    private function normalizeLowMediumHigh(string $value, string $default): string
    {
        return match (strtolower(trim($value))) {
            'baja', 'low', 'b' => Task::PRIORITY_LOW,
            'alta', 'high', 'h' => Task::PRIORITY_HIGH,
            'media', 'medium', 'm' => Task::PRIORITY_MEDIUM,
            default => $default,
        };
    }

    /**
     * @return array<int, array{value: string}>
     */
    private function toValueRows(mixed $value): array
    {
        if (is_string($value)) {
            $value = trim($value);

            return $value !== '' ? [['value' => $value]] : [];
        }

        $rows = [];

        foreach ($this->scalarArray($value) as $item) {
            $rows[] = ['value' => $item];
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function scalarArray(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $values = [];

        foreach ($value as $item) {
            if (is_array($item)) {
                $item = $item['value'] ?? $item['name'] ?? $item['text'] ?? null;
            }

            $text = $this->str($item);

            if ($text !== '') {
                $values[] = $text;
            }
        }

        return array_values($values);
    }

    /**
     * @param  array<int, string>  $fields
     * @param  array<string, callable(array<string, mixed>): string>  $extractors
     * @return array<int, array<string, string>>
     */
    private function normalizeRows(mixed $value, array $fields, array $extractors): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $clean = [];
            $hasValue = false;

            foreach ($fields as $field) {
                $extractor = $extractors[$field] ?? static fn (array $item): string => (string) ($item[$field] ?? '');
                $text = $this->str($extractor($row));
                $clean[$field] = $text;
                $hasValue = $hasValue || $text !== '';
            }

            if ($hasValue) {
                $rows[] = $clean;
            }
        }

        return array_values($rows);
    }

    /**
     * @return array<int, array{code: string, name: string, description: string, priority: string}>
     */
    private function normalizeRequirementRows(mixed $value, string $prefix): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = $this->str($row['name'] ?? $row['title'] ?? '');
            $description = $this->str($row['description'] ?? $row['definition'] ?? '');
            $code = Str::upper($this->str($row['code'] ?? ''));
            $priority = SoftwareRequirementSpec::normalizePriority($row['priority'] ?? SoftwareRequirementSpec::PRIORITY_MEDIUM);

            if ($name === '' && $description === '' && $code === '') {
                continue;
            }

            $rows[] = [
                'code' => substr($code, 0, 20),
                'name' => $name,
                'description' => $description,
                'priority' => $priority,
            ];
        }

        return $this->ensureRowCodes($rows, $prefix);
    }

    /**
     * @return array<int, array{code: string, name: string, definition: string}>
     */
    private function normalizeBusinessRules(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = $this->str($row['name'] ?? $row['title'] ?? '');
            $definition = $this->str($row['definition'] ?? $row['description'] ?? '');
            $code = Str::upper($this->str($row['code'] ?? ''));

            if ($name === '' && $definition === '' && $code === '') {
                continue;
            }

            $rows[] = [
                'code' => substr($code, 0, 20),
                'name' => $name,
                'definition' => $definition,
            ];
        }

        return $this->ensureRowCodes($rows, 'RN');
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array<int, array<string, string>>
     */
    private function ensureRowCodes(array $rows, string $prefix): array
    {
        $max = 0;

        foreach ($rows as $row) {
            if (preg_match('/-(\d+)$/', (string) ($row['code'] ?? ''), $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        foreach ($rows as &$row) {
            if (($row['code'] ?? '') === '') {
                $max++;
                $row['code'] = sprintf('%s-%02d', strtoupper($prefix), $max);
            }
        }
        unset($row);

        return array_values($rows);
    }

    /**
     * @param  array<int, array{value: string}>  $rows
     * @return array<int, string>|null
     */
    private function stringList(array $rows): ?array
    {
        $values = [];

        foreach ($rows as $row) {
            $value = is_array($row) ? $this->str($row['value'] ?? '') : $this->str($row);

            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values !== [] ? array_values($values) : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $fields
     * @return array<int, array<string, string>>|null
     */
    private function nullableRows(array $rows, array $fields): ?array
    {
        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $cleanRow = [];
            $hasValue = false;

            foreach ($fields as $field) {
                $value = $this->str($row[$field] ?? '');
                $cleanRow[$field] = $value;
                $hasValue = $hasValue || $value !== '';
            }

            if ($hasValue) {
                $clean[] = $cleanRow;
            }
        }

        return $clean !== [] ? array_values($clean) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     */
    private function validateOrFail(array $data, array $rules, array $messages = []): void
    {
        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            throw new AiException('La IA devolvió datos incompletos o inválidos: '.(string) $validator->errors()->first());
        }
    }

    private function str(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (is_int($value) || is_float($value)) {
            return trim((string) $value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return '';
    }

    private function boolVal(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value !== 0;
        }

        $normalized = strtolower($this->str($value));

        return in_array($normalized, ['1', 'true', 'si', 'sí', 'yes', 'y', 'on'], true);
    }

    private function dateVal(mixed $value): ?string
    {
        $text = $this->str($value);

        if ($text === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) === 1) {
            return $text;
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (Throwable) {
            return $text;
        }
    }

    private function timeVal(mixed $value): ?string
    {
        $text = $this->str($value);

        if ($text === '') {
            return null;
        }

        if (preg_match('/(\d{1,2}):(\d{2})/', $text, $matches) !== 1) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private function textOrDash(string $value): string
    {
        return trim($value) !== '' ? trim($value) : '—';
    }

    private function limitText(string $value, int $limit): string
    {
        $value = trim($value);

        if ($value === '') {
            return '—';
        }

        return Str::limit($value, $limit, '…');
    }
}
