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

class SoftwareRequirementSpec extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_OBSOLETE = 'obsolete';

    public const PRIORITY_HIGH = 'Alta';

    public const PRIORITY_MEDIUM = 'Media';

    public const PRIORITY_LOW = 'Baja';

    public const DEFAULT_VERSION = 'V.1.0';

    public const DEFAULT_ORGANIZATION = 'Palmas Oleaginosas Bucarelia S.A.S. NIT 860.009.787-9';

    public const DEFAULT_RESPONSIBLE_AREA = 'Gestión Informática';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'project_id',
        'source_meeting_minute_id',
        'title',
        'subtitle',
        'version',
        'status',
        'issue_date',
        'organization',
        'responsible_area',
        'source_document_label',
        'project_team',
        'author_name',
        'target_platform',
        'introduction_background',
        'system_purpose',
        'specific_objectives',
        'scope_summary',
        'scope_modules',
        'exclusions',
        'architecture_description',
        'lifecycle_states',
        'general_functions',
        'user_roles',
        'functional_requirements',
        'non_functional_requirements',
        'business_rules',
        'technical_annex_entities',
        'created_by',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => self::DEFAULT_VERSION,
        'status' => self::STATUS_DRAFT,
        'organization' => self::DEFAULT_ORGANIZATION,
        'responsible_area' => self::DEFAULT_RESPONSIBLE_AREA,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'specific_objectives' => 'array',
            'scope_modules' => 'array',
            'exclusions' => 'array',
            'lifecycle_states' => 'array',
            'general_functions' => 'array',
            'user_roles' => 'array',
            'functional_requirements' => 'array',
            'non_functional_requirements' => 'array',
            'business_rules' => 'array',
            'technical_annex_entities' => 'array',
        ];
    }

    /**
     * Available document statuses with their Spanish labels.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Borrador',
            self::STATUS_IN_REVIEW => 'En revisión',
            self::STATUS_APPROVED => 'Aprobado',
            self::STATUS_OBSOLETE => 'Obsoleto',
        ];
    }

    /**
     * Available requirement priorities.
     *
     * @return array<string, string>
     */
    public static function priorities(): array
    {
        return [
            self::PRIORITY_HIGH => 'Alta',
            self::PRIORITY_MEDIUM => 'Media',
            self::PRIORITY_LOW => 'Baja',
        ];
    }

    /**
     * Normalize a priority value to its canonical Spanish form.
     */
    public static function normalizePriority(mixed $priority): string
    {
        return match (strtolower(trim((string) $priority))) {
            'alta', 'high', 'h' => self::PRIORITY_HIGH,
            'baja', 'low', 'b' => self::PRIORITY_LOW,
            default => self::PRIORITY_MEDIUM,
        };
    }

    /**
     * Scope a query to search specs by code, title, version or platform.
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
                ->orWhere('version', 'like', "%{$term}%")
                ->orWhere('target_platform', 'like', "%{$term}%");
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
     * Scope a query by document status.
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
     * The project this specification belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The meeting minute that originated this document, if any.
     *
     * @return BelongsTo<MeetingMinute, $this>
     */
    public function sourceMeetingMinute(): BelongsTo
    {
        return $this->belongsTo(MeetingMinute::class, 'source_meeting_minute_id');
    }

    /**
     * The user who created this specification.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate the next suggested consecutive code (ERS-YYYY-NNNN).
     */
    public static function nextSuggestedCode(?int $year = null): string
    {
        $year ??= (int) Carbon::today()->year;
        $prefix = sprintf('ERS-%d-', $year);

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
     * Increment the patch component of a version (V.1.0 -> V.1.1).
     */
    public static function nextVersion(string $version): string
    {
        $version = trim($version);

        if (preg_match('/^[Vv]\.?(\d+)\.(\d+)$/', $version, $matches) === 1) {
            return sprintf('V.%d.%d', (int) $matches[1], (int) $matches[2] + 1);
        }

        if (preg_match('/^(\d+)\.(\d+)$/', $version, $matches) === 1) {
            return sprintf('%d.%d', (int) $matches[1], (int) $matches[2] + 1);
        }

        return 'V.1.1';
    }

    /**
     * Suggest the next numbered row code (RF-01, RNF-01, RN-01...) from existing rows.
     *
     * @param  iterable<int|string, mixed>  $rows  Arrays with a 'code' key or plain code strings.
     */
    public static function nextRequirementCode(string $prefix, iterable $rows): string
    {
        $max = 0;

        foreach ($rows as $row) {
            $code = is_array($row) ? (string) ($row['code'] ?? '') : (string) $row;

            if (preg_match('/-(\d+)$/', trim($code), $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return sprintf('%s-%02d', strtoupper(trim($prefix)), $max + 1);
    }

    /**
     * Spanish label for the document status.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => self::statuses()[$this->status] ?? ucfirst((string) $this->status)
        );
    }

    /**
     * Badge variant associated with the document status.
     */
    protected function statusVariant(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_DRAFT => 'neutral',
                self::STATUS_IN_REVIEW => 'warning',
                self::STATUS_APPROVED => 'success',
                self::STATUS_OBSOLETE => 'danger',
                default => 'neutral',
            }
        );
    }

    /**
     * Hex color associated with the document status.
     */
    protected function statusColor(): Attribute
    {
        return Attribute::get(
            fn (): string => match ($this->status) {
                self::STATUS_DRAFT => '#64748b',
                self::STATUS_IN_REVIEW => '#d97706',
                self::STATUS_APPROVED => '#059669',
                self::STATUS_OBSOLETE => '#dc2626',
                default => '#64748b',
            }
        );
    }

    /**
     * Number of documented functional requirements.
     */
    protected function functionalRequirementsCount(): Attribute
    {
        return Attribute::get(
            fn (): int => is_array($this->functional_requirements) ? count($this->functional_requirements) : 0
        );
    }

    /**
     * Number of documented non-functional requirements.
     */
    protected function nonFunctionalRequirementsCount(): Attribute
    {
        return Attribute::get(
            fn (): int => is_array($this->non_functional_requirements) ? count($this->non_functional_requirements) : 0
        );
    }

    /**
     * Number of documented business rules.
     */
    protected function businessRulesCount(): Attribute
    {
        return Attribute::get(
            fn (): int => is_array($this->business_rules) ? count($this->business_rules) : 0
        );
    }
}
