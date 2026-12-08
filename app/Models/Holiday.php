<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\HolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable(['date', 'name'])]
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasFactory;

    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Carbon::parse($value) : null,
            set: fn (mixed $value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    /**
     * Holiday names between two dates, keyed by `Y-m-d`.
     *
     * @return array<string, string>
     */
    public static function between(CarbonInterface $from, CarbonInterface $to): array
    {
        return self::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->mapWithKeys(fn (self $holiday) => [$holiday->date->toDateString() => $holiday->name])
            ->all();
    }
}
