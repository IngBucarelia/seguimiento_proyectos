<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DailyLogItem extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'daily_log_id',
        'project_id',
        'task_id',
        'start_time',
        'end_time',
        'minutes',
        'activity',
    ];

    /**
     * Computed attributes appended to array representations.
     *
     * @var list<string>
     */
    protected $appends = [
        'hours',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minutes' => 'integer',
        ];
    }

    /**
     * The daily log this block belongs to.
     *
     * @return BelongsTo<DailyLog, $this>
     */
    public function dailyLog(): BelongsTo
    {
        return $this->belongsTo(DailyLog::class);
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
     * Optional related task.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Duration of the block in hours.
     */
    protected function hours(): Attribute
    {
        return Attribute::get(
            fn (): float => round($this->minutes / 60, 2)
        );
    }

    /**
     * Calculate minutes between two valid H:i times.
     */
    public static function calculateMinutes(?string $startTime, ?string $endTime): ?int
    {
        $start = self::parseTime($startTime);
        $end = self::parseTime($endTime);

        if ($start === null || $end === null) {
            return null;
        }

        $startMinutes = ($start->hour * 60) + $start->minute;
        $endMinutes = ($end->hour * 60) + $end->minute;

        if ($endMinutes < $startMinutes) {
            return null;
        }

        return $endMinutes - $startMinutes;
    }

    private static function parseTime(?string $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        $value = substr(trim($value), 0, 5);

        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
            return null;
        }

        return Carbon::createFromFormat('H:i', $value);
    }
}
