<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class ImprovementSuggestion extends Model
{
    use SoftDeletes;

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const STATUS_PENDING = 'pending';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CONVERTED = 'converted';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'user_id',
        'title',
        'description',
        'expected_benefit',
        'priority',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'converted_task_id',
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
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Keep review metadata in sync with the suggestion status.
     */
    protected static function booted(): void
    {
        static::saving(function (ImprovementSuggestion $suggestion): void {
            if (in_array($suggestion->status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
                $reviewerId = Auth::id();

                if ($reviewerId !== null) {
                    $suggestion->reviewed_by = $reviewerId;
                }

                if (($suggestion->exists && $suggestion->isDirty('status')) || $suggestion->reviewed_at === null) {
                    $suggestion->reviewed_at = now();
                }

                return;
            }

            if ($suggestion->status === self::STATUS_CONVERTED) {
                $suggestion->reviewed_by ??= Auth::id();
                $suggestion->reviewed_at ??= now();

                return;
            }

            $suggestion->reviewed_by = null;
            $suggestion->reviewed_at = null;
        });
    }

    /**
     * Available priorities with their Spanish labels.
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
     * Available statuses with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_UNDER_REVIEW => 'En revisión',
            self::STATUS_APPROVED => 'Aprobada',
            self::STATUS_REJECTED => 'Rechazada',
            self::STATUS_CONVERTED => 'Convertida en tarea',
        ];
    }

    /**
     * Scope a query to search suggestions by title, description, benefit or admin notes.
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('expected_benefit', 'like', "%{$term}%")
                ->orWhere('admin_notes', 'like', "%{$term}%");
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
     * Scope a query by suggestion status.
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
     * Scope a query by suggestion priority.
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
     * The project this improvement suggestion belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The user who proposed the improvement.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The administrator who reviewed the suggestion.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * The task created from this suggestion, if converted.
     *
     * @return BelongsTo<Task, $this>
     */
    public function convertedTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'converted_task_id');
    }

    /**
     * Spanish label for the suggestion status.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::statuses()[$this->status] ?? ucfirst((string) $this->status)
        );
    }

    /**
     * Hex color associated with the suggestion status.
     */
    protected function statusColor(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_PENDING => '#64748b',
                self::STATUS_UNDER_REVIEW => '#d97706',
                self::STATUS_APPROVED => '#059669',
                self::STATUS_REJECTED => '#dc2626',
                self::STATUS_CONVERTED => '#7c3aed',
                default => '#64748b',
            }
        );
    }

    /**
     * Badge variant associated with the suggestion status.
     */
    protected function statusVariant(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_PENDING => 'neutral',
                self::STATUS_UNDER_REVIEW => 'warning',
                self::STATUS_APPROVED => 'success',
                self::STATUS_REJECTED => 'danger',
                self::STATUS_CONVERTED => 'primary',
                default => 'neutral',
            }
        );
    }

    /**
     * Spanish label for the suggestion priority.
     */
    protected function priorityLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::priorities()[$this->priority] ?? ucfirst((string) $this->priority)
        );
    }

    /**
     * Hex color associated with the suggestion priority.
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
     * Badge variant associated with the suggestion priority.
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
