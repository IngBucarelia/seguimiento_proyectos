<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Models\DailyLog;
use App\Models\DailyLogItem;
use App\Models\DeliveryAct;
use App\Models\ImprovementSuggestion;
use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
use App\Models\Task;
use App\Support\RecordVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Component;

class ExecutiveDashboard extends Component
{
    public function render(): View
    {
        $today = Carbon::today();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $projectsBreakdown = RecordVisibility::apply(Project::query())
            ->withCount([
                'tasks as total_tasks_count' => fn (Builder $query) => RecordVisibility::apply($query),
                'tasks as open_tasks_count' => fn (Builder $query) => RecordVisibility::apply($query)
                    ->where('status', '!=', Task::STATUS_COMPLETED),
                'tasks as completed_tasks_count' => fn (Builder $query) => RecordVisibility::apply($query)
                    ->where('status', Task::STATUS_COMPLETED),
                'improvementSuggestions as improvement_suggestions_count' => fn (Builder $query) => RecordVisibility::apply(
                    $query,
                    'user_id',
                ),
                'improvementSuggestions as pending_suggestions_count' => fn (Builder $query) => RecordVisibility::apply(
                    $query,
                    'user_id',
                )->whereIn('status', [
                    ImprovementSuggestion::STATUS_PENDING,
                    ImprovementSuggestion::STATUS_UNDER_REVIEW,
                ]),
                'requirementSpecs as requirement_specs_count' => fn (Builder $query) => RecordVisibility::apply($query),
            ])
            ->withSum(
                [
                    'dailyLogItems as total_minutes' => fn (Builder $query) => $query
                        ->whereHas(
                            'dailyLog',
                            fn (Builder $dailyLogQuery) => RecordVisibility::apply(
                                $dailyLogQuery,
                                'user_id',
                            ),
                        ),
                ],
                'minutes',
            )
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'status', 'color']);

        $totalProjects = $projectsBreakdown->count();
        $activeProjects = $projectsBreakdown->where('status', Project::STATUS_ACTIVE)->count();

        $taskCounts = RecordVisibility::apply(Task::query())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalTasks = (int) $taskCounts->sum();
        $completedTasks = (int) ($taskCounts[Task::STATUS_COMPLETED] ?? 0);
        $openTasks = $totalTasks - $completedTasks;
        $taskProgress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0.0;

        $weekMinutes = (int) RecordVisibility::apply(
            DailyLogItem::query(),
            'daily_logs.user_id',
        )
            ->join('daily_logs', 'daily_logs.id', '=', 'daily_log_items.daily_log_id')
            ->whereBetween('daily_logs.date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->sum('daily_log_items.minutes');

        $monthMinutes = (int) RecordVisibility::apply(
            DailyLogItem::query(),
            'daily_logs.user_id',
        )
            ->join('daily_logs', 'daily_logs.id', '=', 'daily_log_items.daily_log_id')
            ->whereBetween('daily_logs.date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('daily_log_items.minutes');

        $activeDaysMonth = RecordVisibility::apply(DailyLog::query(), 'user_id')
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->where('is_non_working_day', false)
            ->distinct()
            ->count('date');

        $weekHours = round($weekMinutes / 60, 2);
        $monthHours = round($monthMinutes / 60, 2);
        $averageHoursPerActiveDay = $activeDaysMonth > 0
            ? round(($monthMinutes / 60) / $activeDaysMonth, 2)
            : 0.0;

        $weekMinutesByDate = RecordVisibility::apply(
            DailyLogItem::query(),
            'daily_logs.user_id',
        )
            ->join('daily_logs', 'daily_logs.id', '=', 'daily_log_items.daily_log_id')
            ->whereBetween('daily_logs.date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->selectRaw('daily_logs.date as log_date, SUM(daily_log_items.minutes) as total_minutes')
            ->groupBy('daily_logs.date')
            ->pluck('total_minutes', 'log_date')
            ->mapWithKeys(static fn (mixed $minutes, mixed $date): array => [
                Carbon::parse((string) $date)->toDateString() => (int) $minutes,
            ]);

        $weekdayLabels = [
            Carbon::MONDAY => 'Lun',
            Carbon::TUESDAY => 'Mar',
            Carbon::WEDNESDAY => 'Mié',
            Carbon::THURSDAY => 'Jue',
            Carbon::FRIDAY => 'Vie',
            Carbon::SATURDAY => 'Sáb',
            Carbon::SUNDAY => 'Dom',
        ];

        $weekChart = [];

        for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
            $day = $weekStart->copy()->addDays($dayOffset);
            $minutes = (int) ($weekMinutesByDate[$day->toDateString()] ?? 0);
            $weekChart[] = [
                'label' => $weekdayLabels[$day->dayOfWeek] ?? '',
                'date_label' => $day->format('d/m'),
                'date' => $day->toDateString(),
                'minutes' => $minutes,
                'hours' => round($minutes / 60, 2),
                'is_today' => $day->isSameDay($today),
            ];
        }

        $maxDayMinutes = max(60, max(array_column($weekChart, 'minutes')));
        $scaleMaxHours = max(1, (int) ceil($maxDayMinutes / 60));

        foreach ($weekChart as &$dayData) {
            $dayData['height'] = round(($dayData['minutes'] / ($scaleMaxHours * 60)) * 140, 2);
        }
        unset($dayData);

        $projectHours = $projectsBreakdown
            ->map(static function (Project $project): array {
                $minutes = (int) ($project->total_minutes ?? 0);

                return [
                    'id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'color' => $project->accent_color,
                    'minutes' => $minutes,
                    'hours' => round($minutes / 60, 2),
                ];
            })
            ->sortByDesc('minutes')
            ->values();

        $maxProjectMinutes = max(1, (int) $projectHours->max('minutes'));

        $projectHours = $projectHours->map(static function (array $project) use ($maxProjectMinutes): array {
            $project['percentage'] = $project['minutes'] > 0
                ? max(4, round(($project['minutes'] / $maxProjectMinutes) * 100, 1))
                : 0;

            return $project;
        });

        $meetingMinutesCount = RecordVisibility::apply(MeetingMinute::query())->count();
        $deliveryActsCount = RecordVisibility::apply(DeliveryAct::query())->count();
        $acceptedDeliveryActsCount = RecordVisibility::apply(DeliveryAct::query())
            ->where('status', DeliveryAct::STATUS_ACCEPTED)
            ->count();

        $suggestionCounts = RecordVisibility::apply(ImprovementSuggestion::query(), 'user_id')
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pendingSuggestions = (int) ($suggestionCounts[ImprovementSuggestion::STATUS_PENDING] ?? 0)
            + (int) ($suggestionCounts[ImprovementSuggestion::STATUS_UNDER_REVIEW] ?? 0);
        $approvedSuggestions = (int) ($suggestionCounts[ImprovementSuggestion::STATUS_APPROVED] ?? 0);
        $convertedSuggestions = (int) ($suggestionCounts[ImprovementSuggestion::STATUS_CONVERTED] ?? 0);
        $totalSuggestions = (int) $suggestionCounts->sum();

        $recentLogs = RecordVisibility::apply(DailyLog::query(), 'user_id')
            ->with(['user:id,name', 'items:id,daily_log_id,start_time,minutes'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $recentMeetingMinutes = RecordVisibility::apply(MeetingMinute::query())
            ->with('project:id,code,name,color')
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $recentDeliveryActs = RecordVisibility::apply(DeliveryAct::query())
            ->with('project:id,code,name,color')
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $recentActs = $recentMeetingMinutes
            ->map(static fn (MeetingMinute $minute): array => [
                'type' => 'meeting',
                'type_label' => 'Reunión',
                'code' => $minute->code,
                'title' => $minute->title,
                'project' => $minute->project,
                'date' => $minute->meeting_date,
                'status_label' => 'Acta de reunión',
                'variant' => 'primary',
                'url' => route('meeting-minutes.index'),
            ])
            ->concat($recentDeliveryActs->map(static fn (DeliveryAct $act): array => [
                'type' => 'delivery',
                'type_label' => 'Entrega',
                'code' => $act->code,
                'title' => $act->title,
                'project' => $act->project,
                'date' => $act->delivery_date,
                'status_label' => $act->status_label,
                'variant' => $act->status_variant,
                'url' => route('delivery-acts.index'),
            ]))
            ->sortByDesc(static fn (array $act): int => $act['date']?->timestamp ?? 0)
            ->take(5)
            ->values();

        $recentSuggestions = RecordVisibility::apply(ImprovementSuggestion::query(), 'user_id')
            ->with(['project:id,code,name,color', 'author:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $requirementSpecsCount = RecordVisibility::apply(SoftwareRequirementSpec::query())->count();
        $approvedRequirementSpecsCount = RecordVisibility::apply(SoftwareRequirementSpec::query())
            ->where('status', SoftwareRequirementSpec::STATUS_APPROVED)
            ->count();

        return view('livewire.dashboard.executive-dashboard', [
            'today' => $today,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'monthStart' => $monthStart,
            'projectsBreakdown' => $projectsBreakdown,
            'weekChart' => $weekChart,
            'scaleMaxHours' => $scaleMaxHours,
            'projectHours' => $projectHours,
            'recentLogs' => $recentLogs,
            'recentActs' => $recentActs,
            'recentSuggestions' => $recentSuggestions,
            'summary' => [
                'active_projects' => $activeProjects,
                'total_projects' => $totalProjects,
                'total_tasks' => $totalTasks,
                'open_tasks' => $openTasks,
                'completed_tasks' => $completedTasks,
                'task_progress' => $taskProgress,
                'week_minutes' => $weekMinutes,
                'week_hours' => $weekHours,
                'month_minutes' => $monthMinutes,
                'month_hours' => $monthHours,
                'active_days_month' => $activeDaysMonth,
                'average_hours_per_active_day' => $averageHoursPerActiveDay,
                'meeting_minutes_count' => $meetingMinutesCount,
                'delivery_acts_count' => $deliveryActsCount,
                'accepted_delivery_acts_count' => $acceptedDeliveryActsCount,
                'pending_suggestions' => $pendingSuggestions,
                'approved_suggestions' => $approvedSuggestions,
                'converted_suggestions' => $convertedSuggestions,
                'total_suggestions' => $totalSuggestions,
                'requirement_specs_count' => $requirementSpecsCount,
                'approved_requirement_specs_count' => $approvedRequirementSpecsCount,
            ],
        ])->extends('layouts.app')->title('| Dashboard');
    }
}
