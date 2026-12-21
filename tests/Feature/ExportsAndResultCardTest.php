<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportsAndResultCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_export_attendance_marks_and_results_excel_for_assigned_section(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $exam = Exam::query()->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-6')->firstOrFail();

        // Without ?download=1: shows full Excel preview page first
        $attPreview = $this->actingAs($teacher)->get("/teacher/exports/attendance?section_id={$sec6A->id}");
        $attPreview->assertOk()
            ->assertSee('Total Attendance Sheet')
            ->assertSee('Download Excel (.xlsx)')
            ->assertSee('download=1', false);

        // With ?download=1: streams actual .xlsx file
        $attResp = $this->actingAs($teacher)->get("/teacher/exports/attendance?section_id={$sec6A->id}&download=1");
        $attResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $attResp->headers->get('content-type'));

        $marksResp = $this->actingAs($teacher)->get("/teacher/exports/marks?exam_id={$exam->id}&section_id={$sec6A->id}&subject_id={$math->id}");
        $marksResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $marksResp->headers->get('content-type'));

        $resResp = $this->actingAs($teacher)->get("/teacher/exports/exams/{$exam->id}/results?section_id={$sec6A->id}");
        $resResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $resResp->headers->get('content-type'));
    }

    public function test_teacher_cannot_export_unassigned_section(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec6B = Section::query()->where('name', 'B')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();

        $this->actingAs($teacher)
            ->get("/teacher/exports/attendance?section_id={$sec6B->id}")
            ->assertForbidden();
    }

    public function test_per_student_result_card_respects_role_ownership(): void
    {
        $exam = Exam::query()->firstOrFail();
        $student1 = Student::query()->where('student_no', '2600001')->firstOrFail();
        $student2 = Student::query()->where('student_no', '2600002')->firstOrFail();

        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $parent = User::query()->where('login', 'P1001')->firstOrFail();

        // Teacher, Admin, Super Admin, owner Student, and linked Parent can view
        foreach ([$teacher, $admin, $superAdmin, $student1->user, $parent] as $allowed) {
            $this->actingAs($allowed)
                ->get(route('results.card', [$exam, $student1]))
                ->assertOk()
                ->assertSee('Ayaan Karim')
                ->assertSee('Academic Progress Report')
                ->assertSee('PASSED');
        }

        // Student 2 cannot view Student 1's result card
        $this->actingAs($student2->user)
            ->get(route('results.card', [$exam, $student1]))
            ->assertForbidden();

        // Parent cannot view unlinked Student 2's result card
        $this->actingAs($parent)
            ->get(route('results.card', [$exam, $student2]))
            ->assertForbidden();
    }
}
