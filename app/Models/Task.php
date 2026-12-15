<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'priority',
        'status',
        'completed_at',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'priority' => self::PRIORITY_MEDIUM,
        'status' => self::STATUS_OPEN,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Keep the completion timestamp in sync with the task status.
     */
    protected static function booted(): void
    {
        static::saving(function (Task $task): void {
            if ($task->status === self::STATUS_COMPLETED) {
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
            self::STATUS_OPEN => 'Abierta',
            self::STATUS_IN_PROGRESS => 'En progreso',
            self::STATUS_COMPLETED => 'Completada',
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
     * Daily log activity blocks associated with this task.
     *
     * @return HasMany<DailyLogItem, $this>
     */
    public function dailyLogItems(): HasMany
    {
        return $this->hasMany(DailyLogItem::class);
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
                self::STATUS_OPEN => '#64748b',
                self::STATUS_IN_PROGRESS => '#d97706',
                self::STATUS_COMPLETED => '#059669',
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
                self::STATUS_OPEN => 'neutral',
                self::STATUS_IN_PROGRESS => 'warning',
                self::STATUS_COMPLETED => 'success',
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
}
