<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class MeetingMinute extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'project_id',
        'title',
        'meeting_date',
        'start_time',
        'end_time',
        'location_or_link',
        'attendees',
        'agenda',
        'notes',
        'agreements',
        'action_items',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'attendees' => 'array',
            'action_items' => 'array',
        ];
    }

    /**
     * Scope a query to search meeting minutes by code, title, agreements or attendees.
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
                ->orWhere('agreements', 'like', "%{$term}%")
                ->orWhere('attendees', 'like', "%{$term}%");
        });
    }

    /**
     * Scope a query by project, including the "general" option for minutes without a project.
     */
    #[Scope]
    protected function byProject(Builder $query, int|string|null $projectId): void
    {
        if ($projectId === 'general') {
            $query->whereNull('project_id');

            return;
        }

        if (is_numeric($projectId)) {
            $query->where('project_id', (int) $projectId);
        }
    }

    /**
     * Scope a query to a date range (inclusive, supporting open-ended ranges).
     */
    #[Scope]
    protected function forDateRange(Builder $query, ?string $start, ?string $end): void
    {
        $start = trim((string) $start);
        $end = trim((string) $end);

        if ($start !== '' && $end !== '') {
            $query->whereBetween('meeting_date', [$start, $end]);

            return;
        }

        if ($start !== '') {
            $query->whereDate('meeting_date', '>=', $start);
        }

        if ($end !== '') {
            $query->whereDate('meeting_date', '<=', $end);
        }
    }

    /**
     * Generate the next suggested consecutive code (ACT-MIN-YYYY-NNNN).
     */
    public static function nextSuggestedCode(?int $year = null): string
    {
        $year ??= (int) Carbon::today()->year;
        $prefix = sprintf('ACT-MIN-%d-', $year);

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
     * Optional related project.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The user who created the meeting minute.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
