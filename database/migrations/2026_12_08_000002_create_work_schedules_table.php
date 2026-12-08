<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->time('mon_thu_in')->default('07:30:00');
            $table->time('mon_thu_out')->default('16:00:00');
            $table->time('fri_in')->default('07:30:00');
            $table->time('fri_out')->default('16:30:00');
            $table->boolean('sat_sun_work')->default(false);
            $table->unsignedInteger('late_tolerance_minutes')->default(15);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
