<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->unsignedInteger('roll')->default(1);
            $table->string('status', 30)->default('active'); // active, promoted, repeated, transferred, withdrawn, completed
            $table->date('started_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['academic_year_id', 'school_class_id', 'section_id']);
            $table->index(['student_id', 'status']);
        });

        // Backfill active enrollments for any existing students
        if (Schema::hasTable('students')) {
            $students = DB::table('students')->get();
            foreach ($students as $st) {
                DB::table('student_enrollments')->insert([
                    'student_id' => $st->id,
                    'academic_year_id' => $st->academic_year_id,
                    'school_class_id' => $st->school_class_id,
                    'section_id' => $st->section_id,
                    'roll' => $st->roll ?? 1,
                    'status' => $st->status === 'active' ? 'active' : 'withdrawn',
                    'started_on' => $st->admitted_on ?? now()->toDateString(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('type', 40); // bonafide, tc, testimonial, character
            $table->string('certificate_no', 50)->unique();
            $table->string('verify_code', 40)->unique();
            $table->date('issued_on');
            $table->string('reason', 255)->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 20)->default('issued'); // issued, revoked
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'status']);
        });

        Schema::create('homeworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->date('due_date');
            $table->decimal('max_marks', 6, 2)->nullable();
            $table->timestamps();

            $table->index(['section_id', 'due_date']);
        });

        Schema::create('homework_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homework_id')->constrained('homeworks')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->string('attachment_url', 255)->nullable();
            $table->decimal('marks_awarded', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->string('status', 20)->default('submitted'); // submitted, graded
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['homework_id', 'student_id']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 30);
            $table->string('leave_type', 40); // casual, sick, annual, maternity, emergency
            $table->date('from_date');
            $table->date('to_date');
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_remarks', 255)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'from_date']);
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('allowance', 12, 2)->default(0);
            $table->decimal('deduction', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->string('status', 20)->default('pending'); // pending, paid
            $table->date('paid_on')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'month']);
        });

        Schema::create('mark_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mark_id')->nullable()->constrained('marks')->nullOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->decimal('old_value', 6, 2)->nullable();
            $table->decimal('new_value', 6, 2)->nullable();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->string('source', 40)->default('manual'); // manual, quick_import, admin_override
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['exam_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mark_revisions');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('homework_submissions');
        Schema::dropIfExists('homeworks');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('student_enrollments');
    }
};
