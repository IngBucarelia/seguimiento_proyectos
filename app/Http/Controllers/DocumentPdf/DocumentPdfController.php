<?php

declare(strict_types=1);

namespace App\Http\Controllers\DocumentPdf;

use App\Http\Controllers\Controller;
use App\Models\DailyLog;
use App\Models\DeliveryAct;
use App\Models\ImprovementSuggestion;
use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
use App\Models\User;
use App\Services\CorporatePdfService;
use App\Services\UserSignatureService;
use App\Support\RecordVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Throwable;

class DocumentPdfController extends Controller
{
    public function __construct(
        protected CorporatePdfService $pdfService,
        protected UserSignatureService $signatureService,
    ) {}

    /**
     * Genera el PDF del Acta de Reunión.
     */
    public function meetingMinute(Request $request, MeetingMinute $minute): Response
    {
        Gate::authorize('view', $minute);

        $minute->load(['project:id,code,name', 'creator:id,name,job_title,signature_path']);

        return $this->respond(
            'pdf.meeting-minute',
            [
                'minute' => $minute,
                'creatorSignatureDataUri' => $this->signatureService->dataUri(
                    $minute->creator?->signature_path,
                ),
            ],
            ['filename' => 'acta-reunion-'.$minute->code.'.pdf'],
            $request,
        );
    }

    /**
     * Genera el PDF del Acta de Entrega.
     */
    public function deliveryAct(Request $request, DeliveryAct $deliveryAct): Response
    {
        Gate::authorize('view', $deliveryAct);

        $deliveryAct->load(['project:id,code,name', 'creator:id,name']);

        return $this->respond(
            'pdf.delivery-act',
            ['act' => $deliveryAct],
            ['filename' => 'acta-entrega-'.$deliveryAct->code.'.pdf'],
            $request,
        );
    }

    /**
     * Genera el PDF de la Especificación de Requisitos (ERS).
     */
    public function requirementSpec(Request $request, SoftwareRequirementSpec $softwareRequirementSpec): Response
    {
        Gate::authorize('view', $softwareRequirementSpec);

        $softwareRequirementSpec->load([
            'project:id,code,name',
            'sourceMeetingMinute:id,code,title,meeting_date',
            'creator:id,name',
        ]);

        return $this->respond(
            'pdf.requirement-spec',
            ['spec' => $softwareRequirementSpec],
            ['filename' => 'ers-'.$softwareRequirementSpec->code.'-'.$softwareRequirementSpec->version.'.pdf'],
            $request,
        );
    }

    /**
     * Genera el PDF del Reporte de Seguimiento Diario / Semanal.
     */
    public function dailyLogsReport(Request $request): Response
    {
        Gate::authorize('viewAny', DailyLog::class);

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        [$start, $end] = $this->resolveDateRange(
            $request->query('start_date'),
            $request->query('end_date'),
        );

        $authenticatedUser = $request->user();

        if (! $authenticatedUser instanceof User) {
            abort(403);
        }

        $user = $authenticatedUser;

        if (isset($validated['user_id'])) {
            abort_unless($authenticatedUser->hasRole('admin'), 403);

            $user = User::query()->findOrFail((int) $validated['user_id']);
        }

        $logs = DailyLog::query()
            ->where('user_id', $user->getKey())
            ->forDateRange($start->toDateString(), $end->toDateString())
            ->with(['items.project:id,code,name', 'items.task:id,code,title', 'user:id,name'])
            ->orderBy('date')
            ->get();

        $totalMinutes = (int) $logs->sum(
            fn (DailyLog $log): int => (int) $log->total_minutes
        );
        $registeredDays = $logs->count();
        $nonWorkingDays = $logs->where('is_non_working_day', true)->count();
        $workedDays = $registeredDays - $nonWorkingDays;
        $totalHours = round($totalMinutes / 60, 2);

        return $this->respond(
            'pdf.daily-logs-report',
            [
                'logs' => $logs,
                'user' => $user,
                'startLabel' => $start->format('d/m/Y'),
                'endLabel' => $end->format('d/m/Y'),
                'registeredDays' => $registeredDays,
                'workedDays' => $workedDays,
                'nonWorkingDays' => $nonWorkingDays,
                'totalMinutes' => $totalMinutes,
                'totalHours' => $totalHours,
            ],
            ['filename' => 'seguimiento-diario-'.$start->format('Ymd').'-'.$end->format('Ymd').'.pdf'],
            $request,
        );
    }

    /**
     * Genera el PDF del Reporte de Proyecto y sus Tareas.
     */
    public function projectReport(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        $project->load([
            'creator:id,name',
            'tasks' => fn (Builder $query) => RecordVisibility::apply($query)->orderBy('code'),
            'requirementSpecs' => fn (Builder $query) => RecordVisibility::apply($query)
                ->orderByDesc('issue_date'),
            'meetingMinutes' => fn (Builder $query) => RecordVisibility::apply($query)
                ->orderByDesc('meeting_date'),
            'deliveryActs' => fn (Builder $query) => RecordVisibility::apply($query)
                ->orderByDesc('delivery_date'),
            'improvementSuggestions' => fn (Builder $query) => RecordVisibility::apply($query, 'user_id')
                ->orderByDesc('created_at'),
            'dailyLogItems' => fn (Builder $query) => $query->whereHas(
                'dailyLog',
                fn (Builder $dailyLogQuery) => RecordVisibility::apply($dailyLogQuery, 'user_id'),
            ),
            'dailyLogItems.dailyLog',
        ]);

        return $this->respond(
            'pdf.project-report',
            [
                'project' => $project,
                'generatedBy' => $request->user(),
            ],
            ['filename' => 'reporte-proyecto-'.$project->code.'.pdf'],
            $request,
        );
    }

    /**
     * Genera el PDF del Reporte de Propuestas de Mejora.
     */
    public function improvementsReport(Request $request): Response
    {
        Gate::authorize('viewAny', ImprovementSuggestion::class);

        $status = $request->query('status');
        $status = is_string($status) && array_key_exists($status, ImprovementSuggestion::statuses())
            ? $status
            : null;

        $priority = $request->query('priority');
        $priority = is_string($priority) && array_key_exists($priority, ImprovementSuggestion::priorities())
            ? $priority
            : null;

        $projectId = $request->query('project_id');
        $projectFilter = is_numeric($projectId)
            ? RecordVisibility::apply(Project::query())->find((int) $projectId)
            : null;

        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';

        $suggestions = RecordVisibility::apply(ImprovementSuggestion::query(), 'user_id')
            ->with(['project:id,code,name', 'author:id,name', 'convertedTask:id,code,title'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($projectFilter !== null, fn ($query) => $query->where('project_id', $projectFilter->id))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($priority !== null, fn ($query) => $query->where('priority', $priority))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $this->respond(
            'pdf.improvements-report',
            [
                'suggestions' => $suggestions,
                'statusLabel' => $status !== null
                    ? ImprovementSuggestion::statuses()[$status]
                    : 'Todos',
                'priorityLabel' => $priority !== null
                    ? ImprovementSuggestion::priorities()[$priority]
                    : 'Todas',
                'projectFilter' => $projectFilter,
                'generatedBy' => $request->user(),
            ],
            ['filename' => 'reporte-mejoras-'.now()->format('Ymd').'.pdf'],
            $request,
        );
    }

    /**
     * Genera el PDF corporativo del Directorio de Usuarios y Roles.
     */
    public function usersReport(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles:id,name')
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => $users->count(),
            'active' => $users->where('is_active', true)->count(),
            'inactive' => $users->where('is_active', false)->count(),
            'admins' => $users->filter(
                fn (User $user): bool => $user->roles->contains('name', 'admin'),
            )->count(),
        ];

        return $this->respond(
            'pdf.users-report',
            [
                'users' => $users,
                'stats' => $stats,
                'generatedBy' => $request->user(),
            ],
            ['filename' => 'directorio-usuarios-'.now()->format('Ymd').'.pdf'],
            $request,
        );
    }

    /**
     * Devuelve el PDF como vista previa inline o como descarga según la petición.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    protected function respond(string $view, array $data, array $options, Request $request): Response
    {
        if ($request->boolean('download')) {
            return $this->pdfService->download($view, $data, $options);
        }

        return $this->pdfService->stream($view, $data, $options);
    }

    /**
     * Normaliza el rango de fechas del reporte diario al comportamiento del módulo.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveDateRange(mixed $startDate, mixed $endDate): array
    {
        $start = $this->parseDateInput($startDate) ?? Carbon::today()->startOfWeek(Carbon::MONDAY);
        $end = $this->parseDateInput($endDate) ?? $start->copy()->endOfWeek(Carbon::SUNDAY);

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    protected function parseDateInput(mixed $value): ?Carbon
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            if ($date === null || $date->format('Y-m-d') !== $value) {
                return null;
            }

            return $date;
        } catch (Throwable) {
            return null;
        }
    }
}
