<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('clock_in_face_hash', 64)->nullable()->index();
            $table->string('clock_out_face_hash', 64)->nullable()->index();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex(['clock_in_face_hash']);
            $table->dropIndex(['clock_out_face_hash']);
            $table->dropColumn(['clock_in_face_hash', 'clock_out_face_hash']);
        });
    }
};
