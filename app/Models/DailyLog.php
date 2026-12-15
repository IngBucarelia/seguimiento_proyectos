<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class DailyLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'date',
        'yesterday_summary',
        'today_plan',
        'impediments',
        'is_non_working_day',
        'non_working_reason',
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_non_working_day' => false,
    ];

    /**
     * Computed attributes appended to array representations.
     *
     * @var list<string>
     */
    protected $appends = [
        'total_minutes',
        'total_hours',
        'date_label',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_non_working_day' => 'boolean',
        ];
    }

    /**
     * Scope a query to a date range (inclusive).
     */
    #[Scope]
    protected function forDateRange(Builder $query, string $start, string $end): void
    {
        $query->whereBetween('date', [$start, $end]);
    }

    /**
     * Scope a query to a single date.
     */
    #[Scope]
    protected function byDate(Builder $query, string $date): void
    {
        $query->whereDate('date', $date);
    }

    /**
     * The user who owns this daily log.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Activity blocks registered for this day.
     *
     * @return HasMany<DailyLogItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DailyLogItem::class)
            ->orderBy('start_time')
            ->orderBy('id');
    }

    /**
     * Total minutes of all activity blocks for this day.
     */
    protected function totalMinutes(): Attribute
    {
        return Attribute::get(function (): int {
            $total = $this->relationLoaded('items')
                ? $this->items->sum('minutes')
                : $this->items()->sum('minutes');

            return (int) $total;
        });
    }

    /**
     * Total hours of all activity blocks for this day.
     */
    protected function totalHours(): Attribute
    {
        return Attribute::get(
            fn (): float => round($this->total_minutes / 60, 2)
        );
    }

    /**
     * Spanish long date label, e.g. "Lunes, 14 de diciembre de 2026".
     */
    protected function dateLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $date = $this->date;

            if (! $date instanceof Carbon) {
                return '';
            }

            $days = [
                0 => 'Domingo',
                1 => 'Lunes',
                2 => 'Martes',
                3 => 'Miércoles',
                4 => 'Jueves',
                5 => 'Viernes',
                6 => 'Sábado',
            ];

            $months = [
                1 => 'enero',
                2 => 'febrero',
                3 => 'marzo',
                4 => 'abril',
                5 => 'mayo',
                6 => 'junio',
                7 => 'julio',
                8 => 'agosto',
                9 => 'septiembre',
                10 => 'octubre',
                11 => 'noviembre',
                12 => 'diciembre',
            ];

            return sprintf(
                '%s, %d de %s de %d',
                $days[$date->dayOfWeek] ?? '',
                $date->day,
                $months[$date->month] ?? '',
                $date->year,
            );
        });
    }
}
