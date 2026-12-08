<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            foreach (['clock_in', 'clock_out'] as $prefix) {
                $table->dateTime($prefix)->nullable();
                $table->string("{$prefix}_photo")->nullable();
                $table->float("{$prefix}_confidence")->nullable();
                $table->decimal("{$prefix}_lat", 10, 7)->nullable();
                $table->decimal("{$prefix}_lng", 10, 7)->nullable();
                $table->unsignedInteger("{$prefix}_distance_meters")->nullable();
            }
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_leave_minutes')->default(0);
            $table->string('status', 20)->default('hadir');
            $table->string('attachment_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
