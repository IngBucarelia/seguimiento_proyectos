<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class DeliveryAct extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_ACCEPTED = 'accepted';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'project_id',
        'title',
        'delivery_date',
        'version_or_milestone',
        'summary',
        'deliverables',
        'acceptance_criteria',
        'observations',
        'delivered_by',
        'received_by',
        'status',
        'accepted_at',
        'created_by',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'accepted_at' => 'datetime',
            'deliverables' => 'array',
        ];
    }

    /**
     * Keep the acceptance timestamp in sync with the delivery act status.
     */
    protected static function booted(): void
    {
        static::saving(function (DeliveryAct $deliveryAct): void {
            if ($deliveryAct->status === self::STATUS_ACCEPTED) {
                $deliveryAct->accepted_at ??= now();
            } else {
                $deliveryAct->accepted_at = null;
            }
        });
    }

    /**
     * Available delivery act statuses with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Borrador',
            self::STATUS_DELIVERED => 'Entregada',
            self::STATUS_ACCEPTED => 'Aceptada',
        ];
    }

    /**
     * Scope a query to search delivery acts by code, title, version, people or deliverables.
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
                ->orWhere('version_or_milestone', 'like', "%{$term}%")
                ->orWhere('delivered_by', 'like', "%{$term}%")
                ->orWhere('received_by', 'like', "%{$term}%")
                ->orWhere('deliverables', 'like', "%{$term}%");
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
     * Scope a query by delivery act status.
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
     * Generate the next suggested consecutive code (ACT-ENT-YYYY-NNNN).
     */
    public static function nextSuggestedCode(?int $year = null): string
    {
        $year ??= (int) Carbon::today()->year;
        $prefix = sprintf('ACT-ENT-%d-', $year);

        $maxSequence = self::withTrashed()
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->reduce(function (int $carry, mixed $code) use ($prefix): int {
                $suffix = substr((string) $code, strlen($prefix));

                return ctype_digit($suffix) ? max($carry, (int) $suffix) : $carry;
            }, 0);

        return sprintf('%s%04d', $prefix, $maxSequence + 1);
    }

    /**
     * The project this delivery act belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The user who created the delivery act.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Spanish label for the delivery act status.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::statuses()[$this->status] ?? ucfirst((string) $this->status)
        );
    }

    /**
     * Hex color associated with the delivery act status.
     */
    protected function statusColor(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_DRAFT => '#64748b',
                self::STATUS_DELIVERED => '#2563eb',
                self::STATUS_ACCEPTED => '#059669',
                default => '#64748b',
            }
        );
    }

    /**
     * Badge variant associated with the delivery act status.
     */
    protected function statusVariant(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_DRAFT => 'neutral',
                self::STATUS_DELIVERED => 'primary',
                self::STATUS_ACCEPTED => 'success',
                default => 'neutral',
            }
        );
    }
}
