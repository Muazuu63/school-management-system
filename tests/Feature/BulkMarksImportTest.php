<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkMarksImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_quick_add_class_subject_students_and_marks_and_cannot_self_approve(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $exam = Exam::query()->firstOrFail();

        $this->actingAs($teacher)
            ->get('/teacher/marks')
            ->assertOk()
            ->assertSee('+ Quick Add')
            ->assertSee('Quick Add Marks (Bulk Import)');

        $response = $this->actingAs($teacher)->post('/teacher/marks/quick-import', [
            'exam_id' => $exam->id,
            'class_name' => '7',
            'section_name' => 'A',
            'subject_name' => 'Physics',
            'full_marks' => 100,
            'pass_marks' => 33,
            'submit_action' => 'approved', // teacher must be downgraded to submitted
            'rows' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001', 'marks' => '88'],
                ['name' => 'Samin Rahman', 'student_no' => '2699001', 'marks' => '76.5'],
            ],
        ]);

        $class7 = SchoolClass::query()->where('name', 'Class 7')->firstOrFail();
        $sec7A = Section::query()->where('school_class_id', $class7->id)->where('name', 'A')->firstOrFail();
        $physics = Subject::query()->where('school_class_id', $class7->id)->where('name', 'Physics')->firstOrFail();

        $response->assertRedirect(route('teacher.marks', [
            'exam_id' => $exam->id,
            'section_id' => $sec7A->id,
            'subject_id' => $physics->id,
        ]));

        $newStudent = Student::query()->where('student_no', '2699001')->firstOrFail();
        $this->assertEquals('Samin Rahman', $newStudent->user->name);

        $mark = Mark::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $newStudent->id)
            ->where('subject_id', $physics->id)
            ->firstOrFail();

        $this->assertEquals(76.50, (float) $mark->marks_obtained);
        $this->assertSame('submitted', $mark->status);
        $this->assertTrue($teacher->employee->teachesSubject($class7->id, $sec7A->id, $physics->id));
    }

    public function test_teacher_cannot_overwrite_approved_mark_via_quick_add(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $exam = Exam::query()->firstOrFail();
        $student = Student::query()->where('student_no', '2600001')->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-6')->firstOrFail();

        Mark::query()->updateOrCreate(
            ['exam_id' => $exam->id, 'student_id' => $student->id, 'subject_id' => $math->id],
            ['marks_obtained' => 91, 'full_marks' => 100, 'status' => 'approved', 'entered_by' => $admin->id, 'reviewed_by' => $admin->id]
        );

        $this->actingAs($teacher)->post('/teacher/marks/quick-import', [
            'exam_id' => $exam->id,
            'class_name' => '6',
            'section_name' => 'A',
            'subject_name' => $math->name,
            'full_marks' => 100,
            'pass_marks' => 33,
            'submit_action' => 'submitted',
            'rows' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001', 'marks' => '15'],
            ],
        ])->assertRedirect();

        $mark = Mark::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('subject_id', $math->id)
            ->firstOrFail();

        $this->assertEquals(91.0, (float) $mark->marks_obtained);
        $this->assertSame('approved', $mark->status);
    }

    public function test_super_admin_cannot_use_quick_add_and_duplicate_ids_rejected(): void
    {
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $exam = Exam::query()->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin/marks')
            ->assertOk()
            ->assertDontSee('+ Quick Add')
            ->assertDontSee('Quick Add Marks (Bulk Import)');

        $this->actingAs($superAdmin)->post('/admin/marks/quick-import', [
            'exam_id' => $exam->id,
            'class_name' => '6',
            'section_name' => 'A',
            'subject_name' => 'English',
            'full_marks' => 100,
            'pass_marks' => 33,
            'submit_action' => 'approved',
            'rows' => [['name' => 'Ayaan Karim', 'student_no' => '2600001', 'marks' => '80']],
        ])->assertForbidden();

        $this->actingAs($admin)->post('/admin/marks/quick-import', [
            'exam_id' => $exam->id,
            'class_name' => '6',
            'section_name' => 'A',
            'subject_name' => 'English',
            'full_marks' => 100,
            'pass_marks' => 33,
            'submit_action' => 'approved',
            'rows' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001', 'marks' => '80'],
                ['name' => 'Ayaan Karim', 'student_no' => '2600001', 'marks' => '85'],
            ],
        ])->assertSessionHasErrors('rows');

        $this->actingAs($admin)->post('/admin/marks/quick-import', [
            'exam_id' => $exam->id,
            'class_name' => '6',
            'section_name' => 'A',
            'subject_name' => 'History',
            'full_marks' => 100,
            'pass_marks' => 33,
            'submit_action' => 'approved',
            'rows' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001', 'marks' => '84'],
            ],
        ])->assertRedirect();

        $history = Subject::query()->where('name', 'History')->firstOrFail();
        $student = Student::query()->where('student_no', '2600001')->firstOrFail();
        $mark = Mark::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->where('subject_id', $history->id)->firstOrFail();
        $this->assertSame('approved', $mark->status);
    }
}
