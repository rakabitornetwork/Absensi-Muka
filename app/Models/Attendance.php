<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'employee_id', 'date',
    'clock_in', 'clock_in_photo', 'clock_in_confidence', 'clock_in_lat', 'clock_in_lng', 'clock_in_distance_meters', 'clock_in_face_hash',
    'clock_out', 'clock_out_photo', 'clock_out_confidence', 'clock_out_lat', 'clock_out_lng', 'clock_out_distance_meters', 'clock_out_face_hash',
    'late_minutes', 'early_leave_minutes', 'status', 'attachment_path', 'notes',
])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    protected $attributes = [
        'late_minutes' => 0,
        'early_leave_minutes' => 0,
        'status' => 'hadir',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'status' => AttendanceStatus::class,
        ];
    }

    /**
     * Stored as plain `Y-m-d` so equality queries and the unique index work on SQLite.
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Carbon::parse($value) : null,
            set: fn (mixed $value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Delete the camera snapshots and any letter no other record still points to.
     */
    public function deleteFiles(): void
    {
        Storage::disk('local')->delete(array_filter([$this->clock_in_photo, $this->clock_out_photo]));

        self::deleteAttachmentIfUnused($this->attachment_path, $this->id);
    }

    public static function deleteAttachmentIfUnused(?string $path, int $exceptId): void
    {
        if ($path && ! self::query()->where('attachment_path', $path)->whereKeyNot($exceptId)->exists()) {
            Storage::disk('local')->delete($path);
        }
    }
}
