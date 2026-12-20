<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Certificate;
use App\Models\Exam;
use App\Models\Homework;
use App\Models\LeaveRequest;
use App\Models\MarkRevision;
use App\Models\Payroll;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleSchoolCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_promote_student_preserving_enrollment_history_and_superadmin_is_read_only(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $student = Student::query()->where('student_no', '2600001')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $sec6B = Section::query()->where('name', 'B')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $year = AcademicYear::current();

        // Seed initial active enrollment row since student came from seeder after migration ran on empty DB
        StudentEnrollment::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $sec6A->school_class_id,
            'section_id' => $sec6A->id,
            'roll' => $student->roll,
            'status' => 'active',
            'started_on' => today()->toDateString(),
        ]);

        $this->actingAs($admin)->get('/admin/promotions?section_id='.$sec6A->id)
            ->assertOk()
            ->assertSee('Ayaan Karim');

        $this->actingAs($admin)->post('/admin/promotions', [
            'student_ids' => [$student->id],
            'target_year_id' => $year->id,
            'target_section_id' => $sec6B->id,
            'action' => 'promoted',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->assertEquals($sec6B->id, $student->fresh()->section_id);
        $this->assertEquals(1, StudentEnrollment::query()->where('student_id', $student->id)->where('status', 'promoted')->count());
        $this->assertEquals(1, StudentEnrollment::query()->where('student_id', $student->id)->where('status', 'active')->count());

        $this->actingAs($superAdmin)->post('/admin/promotions', [
            'student_ids' => [$student->id],
            'target_year_id' => $year->id,
            'target_section_id' => $sec6A->id,
            'action' => 'transferred',
        ])->assertForbidden();
    }

    public function test_admin_can_issue_print_verify_and_revoke_certificate(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $student = Student::query()->where('student_no', '2600001')->firstOrFail();

        $this->actingAs($admin)->post('/admin/certificates', [
            'student_id' => $student->id,
            'type' => 'bonafide',
            'issued_on' => today()->toDateString(),
            'reason' => 'Passport verification',
        ])->assertRedirect()->assertSessionHas('ok');

        $cert = Certificate::query()->firstOrFail();

        $this->actingAs($admin)->get('/certificates/'.$cert->id.'/print')
            ->assertOk()
            ->assertSee($cert->certificate_no)
            ->assertSee('Ayaan Karim');

        // Public verification endpoint works without auth
        $this->get('/verify-certificate/'.$cert->verify_code)
            ->assertOk()
            ->assertSee('VALID CERTIFICATE')
            ->assertSee('Ayaan Karim');

        // Super Admin read-only
        $this->actingAs($superAdmin)->post('/admin/certificates', [
            'student_id' => $student->id,
            'type' => 'tc',
            'issued_on' => today()->toDateString(),
        ])->assertForbidden();

        // Admin revoke updates public verification page
        $this->actingAs($admin)->post('/admin/certificates/'.$cert->id.'/revoke')->assertRedirect();
        $this->get('/verify-certificate/'.$cert->verify_code)
            ->assertOk()
            ->assertSee('REVOKED CERTIFICATE');
    }

    public function test_homework_assign_submit_grade_and_role_guards(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $studentUser = User::query()->where('login', '2600001')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-6')->firstOrFail();

        $this->actingAs($teacher)->post('/teacher/homework', [
            'section_id' => $sec6A->id,
            'subject_id' => $math->id,
            'title' => 'Algebra Worksheet 1',
            'description' => 'Solve questions 1-10',
            'due_date' => today()->addDays(3)->toDateString(),
            'max_marks' => 20,
        ])->assertRedirect()->assertSessionHas('ok');

        $hw = Homework::query()->firstOrFail();

        $this->actingAs($studentUser)->get('/student/homework')
            ->assertOk()
            ->assertSee('Algebra Worksheet 1');

        $this->actingAs($studentUser)->post('/student/homework/'.$hw->id.'/submit', [
            'answer_text' => 'Completed all 10 problems in notebook.',
        ])->assertRedirect()->assertSessionHas('ok');

        $sub = $hw->submissions()->firstOrFail();
        $this->actingAs($teacher)->post('/teacher/homework/submissions/'.$sub->id.'/grade', [
            'marks_awarded' => 18,
            'feedback' => 'Great work!',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->assertSame('graded', $sub->fresh()->status);
    }

    public function test_staff_leaves_payroll_and_mark_revisions(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();

        // Teacher applies for leave
        $this->actingAs($teacher)->post('/leaves', [
            'leave_type' => 'casual',
            'from_date' => today()->toDateString(),
            'to_date' => today()->addDay()->toDateString(),
            'reason' => 'Family function',
        ])->assertRedirect()->assertSessionHas('ok');

        $leave = LeaveRequest::query()->firstOrFail();

        // Super Admin read-only
        $this->actingAs($superAdmin)->post('/admin/leaves/'.$leave->id.'/review', ['decision' => 'approved'])->assertForbidden();

        // Admin approves
        $this->actingAs($admin)->post('/admin/leaves/'.$leave->id.'/review', ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $leave->fresh()->status);

        // Payroll generate & mark paid
        $month = now()->format('Y-m');
        $this->actingAs($admin)->post('/admin/payroll/generate', ['month' => $month])->assertRedirect();
        $slip = Payroll::query()->where('month', $month)->firstOrFail();
        $this->actingAs($superAdmin)->post('/admin/payroll/'.$slip->id.'/pay')->assertForbidden();
        $this->actingAs($admin)->post('/admin/payroll/'.$slip->id.'/pay', ['allowance' => 2000, 'deduction' => 500])->assertRedirect();
        $this->assertSame('paid', $slip->fresh()->status);

        // Mark revision log captures updates
        $exam = Exam::query()->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $math = Subject::query()->where('code', 'MATH-6')->firstOrFail();
        $student = Student::query()->where('student_no', '2600001')->firstOrFail();

        $this->actingAs($admin)->post('/admin/marks', [
            'exam_id' => $exam->id,
            'section_id' => $sec6A->id,
            'subject_id' => $math->id,
            'submit_action' => 'approved',
            'marks' => [$student->id => '95'],
        ])->assertRedirect();

        $this->assertGreaterThan(0, MarkRevision::query()->where('student_id', $student->id)->where('subject_id', $math->id)->count());
        $this->actingAs($superAdmin)->get('/admin/marks/revisions')->assertOk()->assertSee('Ayaan Karim');
    }
}
