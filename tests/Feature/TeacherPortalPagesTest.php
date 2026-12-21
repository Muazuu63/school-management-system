<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherPortalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_access_all_new_erp_menu_pages(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $exam = Exam::query()->firstOrFail();

        $this->actingAs($teacher)->get('/teacher/classes')->assertOk()->assertSee('Class 6 – A');
        $this->actingAs($teacher)->get('/teacher/subjects')
            ->assertOk()
            ->assertSee('Select a Class to View Subjects')
            ->assertSee('Class 6');
        $this->actingAs($teacher)->get("/teacher/subjects?class_id={$sec6A->school_class_id}")
            ->assertOk()
            ->assertSee('Mathematics');
        $this->actingAs($teacher)->get('/teacher/attendance/report?section_id='.$sec6A->id.'&month='.now()->format('Y-m'))
            ->assertOk()
            ->assertSee('Attendance Report')
            ->assertSee('Ayaan Karim');
        $this->actingAs($teacher)->get('/teacher/exams')
            ->assertOk()
            ->assertSee('Select a Class to View Exam Schedule')
            ->assertSee('Class 6');
        $this->actingAs($teacher)->get("/teacher/exams?class_id={$sec6A->school_class_id}")
            ->assertOk()
            ->assertSee($exam->name);
        $this->actingAs($teacher)->get("/teacher/results?exam_id={$exam->id}&section_id={$sec6A->id}")
            ->assertOk()
            ->assertSee('Ayaan Karim')
            ->assertSee('View Card');
        // Step 1: Student List first shows assigned Class names (not full student table yet)
        $this->actingAs($teacher)->get('/teacher/students')
            ->assertOk()
            ->assertSee('Select a Class to View Students')
            ->assertSee('Class 6 – A')
            ->assertDontSee('Mehedi Hasan'); // Mehedi is in unassigned Class 6 – B

        // Step 2: Clicking a class shows that class's students
        $this->actingAs($teacher)->get('/teacher/students?section_id='.$sec6A->id)
            ->assertOk()
            ->assertSee('Ayaan Karim')
            ->assertDontSee('Mehedi Hasan');
    }

    public function test_teacher_is_blocked_from_unassigned_section_reports_and_students(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec6B = Section::query()->where('name', 'B')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $exam = Exam::query()->firstOrFail();

        $this->actingAs($teacher)->get('/teacher/attendance/report?section_id='.$sec6B->id)->assertForbidden();
        $this->actingAs($teacher)->get("/teacher/results?exam_id={$exam->id}&section_id={$sec6B->id}")->assertForbidden();
        $this->actingAs($teacher)->get('/teacher/students?section_id='.$sec6B->id)->assertForbidden();
    }

    public function test_non_teachers_cannot_access_teacher_portal_pages(): void
    {
        $student = User::query()->where('login', '2600001')->firstOrFail();

        foreach (['/teacher/classes', '/teacher/subjects', '/teacher/attendance/report', '/teacher/exams', '/teacher/results', '/teacher/students'] as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }
    }
}
