<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\WorkScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'mon_thu_in', 'mon_thu_out', 'fri_in', 'fri_out', 'sat_sun_work', 'late_tolerance_minutes'])]
class WorkSchedule extends Model
{
    /** @use HasFactory<WorkScheduleFactory> */
    use HasFactory;

    protected $attributes = [
        'mon_thu_in' => '07:30:00',
        'mon_thu_out' => '16:00:00',
        'fri_in' => '07:30:00',
        'fri_out' => '16:30:00',
        'sat_sun_work' => false,
        'late_tolerance_minutes' => 15,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sat_sun_work' => 'boolean',
            'late_tolerance_minutes' => 'integer',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Schedule applied to employees that have none assigned.
     */
    public static function fallback(): self
    {
        return self::query()->oldest('id')->first() ?? new self(['name' => 'Jam Kerja Reguler Dinas']);
    }

    public function worksOnWeekday(CarbonInterface $date): bool
    {
        return $this->sat_sun_work || ! $date->isWeekend();
    }

    public function startsAt(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimeFromTimeString($date->isFriday() ? $this->fri_in : $this->mon_thu_in);
    }

    public function endsAt(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimeFromTimeString($date->isFriday() ? $this->fri_out : $this->mon_thu_out);
    }
}
