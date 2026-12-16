<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_REVIEW = 'review';

    public const STATUS_DONE = 'done';

    // Mantener constantes antiguas para compatibilidad
    public const STATUS_OPEN = self::STATUS_PENDING;

    public const STATUS_COMPLETED = self::STATUS_DONE;

    public const REQUIREMENT_TYPE_FUNCTIONAL = 'functional';

    public const REQUIREMENT_TYPE_NON_FUNCTIONAL = 'non_functional';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'requirement_spec_id',
        'requirement_type',
        'requirement_code',
        'code',
        'title',
        'description',
        'priority',
        'status',
        'due_date',
        'completed_at',
        'created_by',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'priority' => self::PRIORITY_MEDIUM,
        'status' => self::STATUS_PENDING,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Keep the completion timestamp in sync with the task status.
     */
    protected static function booted(): void
    {
        static::saving(function (Task $task): void {
            if ($task->status === self::STATUS_DONE) {
                $task->completed_at ??= now();
            } else {
                $task->completed_at = null;
            }
        });
    }

    /**
     * Available task priorities with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function priorities(): array
    {
        return [
            self::PRIORITY_LOW => 'Baja',
            self::PRIORITY_MEDIUM => 'Media',
            self::PRIORITY_HIGH => 'Alta',
        ];
    }

    /**
     * Available task statuses with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_IN_PROGRESS => 'En progreso',
            self::STATUS_REVIEW => 'En revisión',
            self::STATUS_DONE => 'Completada',
        ];
    }

    /**
     * Available requirement types with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function requirementTypes(): array
    {
        return [
            self::REQUIREMENT_TYPE_FUNCTIONAL => 'Funcional',
            self::REQUIREMENT_TYPE_NON_FUNCTIONAL => 'No funcional',
        ];
    }

    /**
     * Scope a query to search tasks by code, title or description.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('code', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    /**
     * Scope a query by project.
     */
    #[Scope]
    protected function byProject(Builder $query, int|string|null $projectId): void
    {
        if (is_numeric($projectId)) {
            $query->where('project_id', (int) $projectId);
        }
    }

    /**
     * Scope a query by task status.
     */
    #[Scope]
    protected function byStatus(Builder $query, ?string $status): void
    {
        $status = trim((string) $status);

        if (array_key_exists($status, self::statuses())) {
            $query->where('status', $status);
        }
    }

    /**
     * Scope a query by task priority.
     */
    #[Scope]
    protected function byPriority(Builder $query, ?string $priority): void
    {
        $priority = trim((string) $priority);

        if (array_key_exists($priority, self::priorities())) {
            $query->where('priority', $priority);
        }
    }

    /**
     * The project this task belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The user who created this task.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The ERS document that owns the linked requirement.
     *
     * @return BelongsTo<SoftwareRequirementSpec, $this>
     */
    public function requirementSpec(): BelongsTo
    {
        return $this->belongsTo(SoftwareRequirementSpec::class);
    }

    /**
     * Daily log activity blocks associated with this task.
     *
     * @return HasMany<DailyLogItem, $this>
     */
    public function dailyLogItems(): HasMany
    {
        return $this->hasMany(DailyLogItem::class);
    }

    /**
     * Suggest the next task code for a given project.
     */
    public static function suggestNextCode(int|Project $project): string
    {
        $projectModel = $project instanceof Project ? $project : Project::find($project);

        if (! $projectModel) {
            return '';
        }

        $prefix = $projectModel->code;

        $lastTask = static::query()
            ->where('code', 'like', "{$prefix}-%")
            ->orderByRaw('CAST(SUBSTRING(code, LENGTH(?) + 2) AS UNSIGNED) DESC', [$prefix])
            ->first();

        if (! $lastTask) {
            return "{$prefix}-1";
        }

        // Extraer el número del último código
        $lastNumber = (int) str_replace("{$prefix}-", '', $lastTask->code);

        return "{$prefix}-".($lastNumber + 1);
    }

    /**
     * Spanish label for the task status.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::statuses()[$this->status] ?? ucfirst((string) $this->status)
        );
    }

    /**
     * Hex color associated with the task status.
     */
    protected function statusColor(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_PENDING => '#64748b',
                self::STATUS_IN_PROGRESS => '#d97706',
                self::STATUS_REVIEW => '#2563eb',
                self::STATUS_DONE => '#059669',
                default => '#64748b',
            }
        );
    }

    /**
     * Badge variant associated with the task status.
     */
    protected function statusVariant(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_PENDING => 'neutral',
                self::STATUS_IN_PROGRESS => 'warning',
                self::STATUS_REVIEW => 'primary',
                self::STATUS_DONE => 'success',
                default => 'neutral',
            }
        );
    }

    /**
     * Spanish label for the task priority.
     */
    protected function priorityLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::priorities()[$this->priority] ?? ucfirst((string) $this->priority)
        );
    }

    /**
     * Hex color associated with the task priority.
     */
    protected function priorityColor(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->priority) {
                self::PRIORITY_LOW => '#64748b',
                self::PRIORITY_MEDIUM => '#d97706',
                self::PRIORITY_HIGH => '#dc2626',
                default => '#64748b',
            }
        );
    }

    /**
     * Badge variant associated with the task priority.
     */
    protected function priorityVariant(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->priority) {
                self::PRIORITY_LOW => 'neutral',
                self::PRIORITY_MEDIUM => 'warning',
                self::PRIORITY_HIGH => 'danger',
                default => 'neutral',
            }
        );
    }

    /**
     * Details of the optional ERS requirement linked to this task.
     *
     * @return Attribute<array{code: string, type: string, type_label: string, name: ?string, description: ?string, priority: ?string, spec_code: string, spec_version: string}|null, never>
     */
    protected function linkedRequirement(): Attribute
    {
        return Attribute::get(function (): ?array {
            if (
                $this->requirement_spec_id === null
                || ! array_key_exists((string) $this->requirement_type, self::requirementTypes())
                || blank($this->requirement_code)
            ) {
                return null;
            }

            $spec = $this->requirementSpec;

            if ($spec === null) {
                return null;
            }

            $field = $this->requirement_type === self::REQUIREMENT_TYPE_FUNCTIONAL
                ? 'functional_requirements'
                : 'non_functional_requirements';
            $rows = is_array($spec->{$field}) ? $spec->{$field} : [];
            $row = collect($rows)->first(
                fn (mixed $candidate): bool => is_array($candidate)
                    && strcasecmp(
                        trim((string) ($candidate['code'] ?? '')),
                        (string) $this->requirement_code,
                    ) === 0,
            );

            return [
                'code' => (string) $this->requirement_code,
                'type' => (string) $this->requirement_type,
                'type_label' => self::requirementTypes()[(string) $this->requirement_type],
                'name' => is_array($row) && filled($row['name'] ?? null)
                    ? (string) $row['name']
                    : null,
                'description' => is_array($row) && filled($row['description'] ?? null)
                    ? (string) $row['description']
                    : null,
                'priority' => is_array($row) && filled($row['priority'] ?? null)
                    ? (string) $row['priority']
                    : null,
                'spec_code' => $spec->code,
                'spec_version' => $spec->version,
            ];
        });
    }

    /**
     * Check if task is overdue.
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->due_date !== null
                && $this->status !== self::STATUS_DONE
                && $this->due_date->isPast()
        );
    }
}
