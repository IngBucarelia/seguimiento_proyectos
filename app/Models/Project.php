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

class Project extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    public const DEFAULT_COLOR = '#2563eb';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
        'status',
        'start_date',
        'end_date',
        'color',
        'created_by',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Available project statuses with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE => 'Activo',
            self::STATUS_PAUSED => 'Pausado',
            self::STATUS_COMPLETED => 'Completado',
        ];
    }

    /**
     * Available accent colors for projects.
     *
     * @return array<string, string>
     */
    public static function colors(): array
    {
        return [
            '#2563eb' => 'Azul',
            '#0891b2' => 'Cian',
            '#059669' => 'Esmeralda',
            '#d97706' => 'Ámbar',
            '#dc2626' => 'Rojo',
            '#db2777' => 'Rosa',
            '#7c3aed' => 'Violeta',
            '#475569' => 'Pizarra',
        ];
    }

    /**
     * Scope a query to only include active projects.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to search projects by code or name.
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
                ->orWhere('name', 'like', "%{$term}%");
        });
    }

    /**
     * The user who created the project.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Tasks associated with this project.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Daily log activity blocks associated with this project.
     *
     * @return HasMany<DailyLogItem, $this>
     */
    public function dailyLogItems(): HasMany
    {
        return $this->hasMany(DailyLogItem::class);
    }

    /**
     * Meeting minutes associated with this project.
     *
     * @return HasMany<MeetingMinute, $this>
     */
    public function meetingMinutes(): HasMany
    {
        return $this->hasMany(MeetingMinute::class);
    }

    /**
     * Delivery acts associated with this project.
     *
     * @return HasMany<DeliveryAct, $this>
     */
    public function deliveryActs(): HasMany
    {
        return $this->hasMany(DeliveryAct::class);
    }

    /**
     * Improvement suggestions associated with this project.
     *
     * @return HasMany<ImprovementSuggestion, $this>
     */
    public function improvementSuggestions(): HasMany
    {
        return $this->hasMany(ImprovementSuggestion::class);
    }

    /**
     * Software requirement specification documents (ERS) associated with this project.
     *
     * @return HasMany<SoftwareRequirementSpec, $this>
     */
    public function requirementSpecs(): HasMany
    {
        return $this->hasMany(SoftwareRequirementSpec::class);
    }

    /**
     * Spanish label for the project status.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::statuses()[$this->status] ?? ucfirst((string) $this->status)
        );
    }

    /**
     * Badge variant associated with the project status.
     */
    protected function statusVariant(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_ACTIVE => 'success',
                self::STATUS_PAUSED => 'warning',
                self::STATUS_COMPLETED => 'primary',
                default => 'neutral',
            }
        );
    }

    /**
     * Hex color associated with the project status.
     */
    protected function statusColor(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_ACTIVE => '#059669',
                self::STATUS_PAUSED => '#d97706',
                self::STATUS_COMPLETED => '#2563eb',
                default => '#64748b',
            }
        );
    }

    /**
     * Safe accent color for visual project elements.
     */
    protected function accentColor(): Attribute
    {
        return Attribute::get(function (): string {
            $color = (string) $this->color;

            return preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1
                ? $color
                : self::DEFAULT_COLOR;
        });
    }
}
