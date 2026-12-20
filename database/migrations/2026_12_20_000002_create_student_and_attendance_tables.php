<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('student_no', 30)->unique();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->unsignedInteger('roll');
            $table->string('guardian_name', 120);
            $table->string('guardian_phone', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->text('address')->nullable();
            $table->date('admitted_on');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique(['academic_year_id', 'school_class_id', 'section_id', 'roll'], 'stu_yr_cls_sec_roll_uniq');
            $table->index(['school_class_id', 'section_id', 'status']);
        });

        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('application_no', 30)->unique();
            $table->string('student_name', 120);
            $table->string('guardian_name', 120);
            $table->string('guardian_phone', 30);
            $table->string('email', 120)->nullable();
            $table->foreignId('applied_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('previous_school', 160)->nullable();
            $table->text('address')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('day_of_week', 15);
            $table->string('start_time', 8);
            $table->string('end_time', 8);
            $table->string('room', 40)->nullable();
            $table->timestamps();
            $table->index(['school_class_id', 'section_id', 'day_of_week']);
            $table->index(['employee_id', 'day_of_week']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 15);
            $table->string('remarks', 200)->nullable();
            $table->foreignId('marked_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'date']);
            $table->index(['school_class_id', 'section_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('admissions');
        Schema::dropIfExists('students');
    }
};
