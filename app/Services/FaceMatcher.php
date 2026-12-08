<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Setting;

/**
 * Matching runs on the server so stored face descriptors never reach the public page.
 */
class FaceMatcher
{
    /**
     * The closest active employee within the configured threshold.
     *
     * @param  list<float|int|string>  $descriptor
     * @return array{employee: Employee, distance: float}|null
     */
    public function match(array $descriptor): ?array
    {
        $best = null;
        $threshold = (float) Setting::values()['face_match_threshold'];

        foreach (Employee::query()->active()->whereNotNull('face_descriptor')->lazyById() as $employee) {
            $distance = $this->distance($descriptor, $employee->face_descriptor);

            if ($distance <= $threshold && ($best === null || $distance < $best['distance'])) {
                $best = ['employee' => $employee, 'distance' => $distance];
            }
        }

        return $best;
    }

    /** A live camera never reproduces a descriptor this closely; only copied data does. */
    public const COPIED_DISTANCE = 0.005;

    /** Extra slack for the turned-head frame, which naturally drifts further from the enrolled face. */
    private const TURNED_FACE_SLACK = 0.2;

    /**
     * Whether the turned-head frame is plausibly the same person, and not a copy of the first.
     *
     * @param  list<float|int|string>  $turned
     * @param  list<float|int|string>  $front
     */
    public function turnedFaceBelongsTo(Employee $employee, array $turned, array $front): bool
    {
        $threshold = (float) Setting::values()['face_match_threshold'];

        return $this->distance($turned, $employee->face_descriptor) <= $threshold + self::TURNED_FACE_SLACK
            && $this->distance($turned, array_map('floatval', $front)) > self::COPIED_DISTANCE;
    }

    /**
     * Fingerprint used to refuse a descriptor that was already submitted once.
     *
     * @param  list<float|int|string>  $descriptor
     */
    public function fingerprint(array $descriptor): string
    {
        return hash('sha256', implode(',', array_map(fn ($value) => number_format((float) $value, 6, '.', ''), $descriptor)));
    }

    /**
     * Euclidean distance between two descriptors.
     *
     * @param  list<float|int|string>  $a
     * @param  list<float|int>  $b
     */
    public function distance(array $a, array $b): float
    {
        $sum = 0.0;

        foreach ($b as $index => $value) {
            $sum += ((float) $a[$index] - $value) ** 2;
        }

        return sqrt($sum);
    }
}
