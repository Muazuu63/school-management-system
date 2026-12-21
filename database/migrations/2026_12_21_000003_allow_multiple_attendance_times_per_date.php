<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('attendances')
            ->whereNull('attendance_time')
            ->orWhere('attendance_time', '')
            ->update(['attendance_time' => '09:00']);

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_student_id_date_unique');
            $table->unique(['student_id', 'date', 'attendance_time'], 'attendances_student_date_time_uniq');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_student_date_time_uniq');
            $table->unique(['student_id', 'date'], 'attendances_student_id_date_unique');
        });
    }
};
