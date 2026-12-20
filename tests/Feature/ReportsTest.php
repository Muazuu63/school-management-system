<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_and_super_admin_can_view_attendance_and_academic_reports(): void
    {
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $exam = Exam::query()->firstOrFail();

        foreach (['admin', 'superadmin'] as $login) {
            $user = User::query()->where('login', $login)->firstOrFail();

            $attResp = $this->actingAs($user)
                ->get("/admin/reports/attendance?section_id={$sec6A->id}&month=".now()->format('Y-m'))
                ->assertOk()
                ->assertSee('Attendance Report')
                ->assertSee('Ayaan Karim')
                ->assertSee('Export Monthly');

            if ($login === 'admin') {
                $attResp->assertSee('Take Attendance');
            } else {
                $attResp->assertDontSee('Take Attendance');
            }

            $this->actingAs($user)
                ->get("/admin/reports/academic?exam_id={$exam->id}&section_id={$sec6A->id}")
                ->assertOk()
                ->assertSee('Academic Performance Report')
                ->assertSee('Pass Rate')
                ->assertSee('Subject-wise Performance')
                ->assertSee('Ayaan Karim')
                ->assertSee('On Track');
        }
    }

    public function test_teacher_academic_report_is_scoped_to_assigned_sections(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $sec6B = Section::query()->where('name', 'B')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $exam = Exam::query()->firstOrFail();

        $this->actingAs($teacher)
            ->get("/teacher/reports/academic?exam_id={$exam->id}&section_id={$sec6A->id}")
            ->assertOk()
            ->assertSee('Academic Performance Report')
            ->assertSee('Ayaan Karim');

        $this->actingAs($teacher)
            ->get("/teacher/reports/academic?exam_id={$exam->id}&section_id={$sec6B->id}")
            ->assertForbidden();

        $teacherAttHtml = $this->actingAs($teacher)
            ->get("/teacher/attendance/report?section_id={$sec6A->id}&month=".now()->format('Y-m'))
            ->assertOk()
            ->assertSee('Take Attendance')
            ->getContent();

        $this->assertSame(1, substr_count($teacherAttHtml, 'title="Attendance Report"'));
    }

    public function test_student_and_parent_cannot_access_staff_reports(): void
    {
        foreach (['2600001', 'P1001'] as $login) {
            $user = User::query()->where('login', $login)->firstOrFail();
            $this->actingAs($user)->get('/admin/reports/attendance')->assertForbidden();
            $this->actingAs($user)->get('/admin/reports/academic')->assertForbidden();
            $this->actingAs($user)->get('/teacher/reports/academic')->assertForbidden();
        }
    }
}
