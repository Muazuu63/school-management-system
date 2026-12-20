<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\FeeLedgerService;
use App\Services\ResultCalculatorService;
use App\Services\TimetableClashService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SchoolSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_load_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('Sunrise Model School');
        $this->get('/notices')->assertOk();
        $this->get('/admission')->assertOk();
        $this->get('/results')->assertOk();
        $this->get('/contact')->assertOk();
    }

    public function test_public_result_lookup_calculates_gpa_and_rank(): void
    {
        $exam = Exam::query()->first();

        $this->get("/results?exam_id={$exam->id}&student_no=2600001")
            ->assertOk()
            ->assertSee('Ayaan Karim')
            ->assertSee('PASSED')
            ->assertSee('Rank: #1');
    }

    public function test_role_isolation_blocks_cross_portal_access(): void
    {
        $student = User::query()->where('login', '2600001')->first();

        $this->actingAs($student)->get('/student')->assertOk();
        $this->actingAs($student)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/superadmin')->assertForbidden();
        $this->actingAs($student)->get('/teacher')->assertForbidden();
        $this->actingAs($student)->get('/accountant')->assertForbidden();
        $this->actingAs($student)->get('/librarian')->assertForbidden();
    }

    public function test_teacher_cannot_access_unassigned_class_attendance(): void
    {
        $teacher = User::query()->where('login', 'T1001')->first();
        $sec6A = Section::query()->where('name', 'A')->first();
        $sec6B = Section::query()->where('name', 'B')->first();

        $this->actingAs($teacher)
            ->get("/teacher/attendance?section_id={$sec6A->id}")
            ->assertOk()
            ->assertSee('Edit Attendance')
            ->assertSee('All Present')
            ->assertSee('All Absent')
            ->assertSee('Save Attendance');

        $this->actingAs($teacher)
            ->get("/teacher/attendance?section_id={$sec6A->id}&mode=take")
            ->assertOk()
            ->assertSee('editing: true', false)
            ->assertSee('All Present')
            ->assertSee('All Absent')
            ->assertSee('Save Attendance');

        $this->actingAs($teacher)->get("/teacher/attendance?section_id={$sec6B->id}")->assertForbidden();
    }

    public function test_admin_can_edit_attendance_while_superadmin_is_read_only(): void
    {
        $sec6A = Section::query()->where('name', 'A')->first();
        $student = Student::query()->where('student_no', '2600001')->first();
        $admin = User::query()->where('login', 'admin')->first();
        $superAdmin = User::query()->where('login', 'superadmin')->first();

        // Admin sees view-first report with Edit Attendance button & can save/change
        $this->actingAs($admin)
            ->get("/admin/attendance?section_id={$sec6A->id}")
            ->assertOk()
            ->assertSee('Edit Attendance')
            ->assertSee('All Present')
            ->assertSee('All Absent')
            ->assertSee('Save Attendance')
            ->assertSee('Marked By');

        $this->actingAs($admin)
            ->post('/admin/attendance', [
                'section_id' => $sec6A->id,
                'date' => today()->toDateString(),
                'status' => [$student->id => 'late'],
            ])->assertRedirect()->assertSessionHas('ok');

        // Super Admin is strictly Read-Only
        $this->actingAs($superAdmin)
            ->get("/admin/attendance?section_id={$sec6A->id}&mode=take")
            ->assertOk()
            ->assertSee('Read-Only View')
            ->assertSee('editing: false', false)
            ->assertDontSee('Edit Attendance')
            ->assertDontSee('Take Attendance')
            ->assertDontSee('Save Attendance')
            ->assertDontSee('All Present');

        $this->actingAs($superAdmin)
            ->post('/admin/attendance', ['section_id' => $sec6A->id])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post('/teacher/attendance', ['section_id' => $sec6A->id])
            ->assertForbidden();
    }

    public function test_student_cannot_view_another_students_receipt(): void
    {
        $otherStudent = User::query()->where('login', '2600002')->first();
        $payment = FeePayment::query()->first();

        $this->actingAs($otherStudent)->get("/receipts/{$payment->id}")->assertForbidden();

        $owner = User::query()->where('login', '2600001')->first();
        $this->actingAs($owner)->get("/receipts/{$payment->id}")->assertOk();
    }

    public function test_fee_ledger_prevents_overpayment_with_bcmath(): void
    {
        $invoice = FeeInvoice::query()->where('status', 'unpaid')->first();
        $accountant = User::query()->where('login', 'ACC1001')->first();

        $this->expectException(ValidationException::class);

        app(FeeLedgerService::class)->collectPayment(
            $invoice,
            '5000.00',
            'bkash',
            'TXN-OVER',
            today()->toDateString(),
            $accountant->id
        );
    }

    public function test_timetable_clash_detection_catches_overlap(): void
    {
        $sec6A = Section::query()->where('name', 'A')->first();
        $teacher = User::query()->where('login', 'T1001')->first()->employee;

        $clash = app(TimetableClashService::class)->findClash(
            $sec6A->schoolClass->students()->first()->academic_year_id,
            $sec6A->id,
            $teacher->id,
            'Sunday',
            '09:15',
            '10:00',
            '101'
        );

        $this->assertNotNull($clash);
    }

    public function test_teacher_cannot_overwrite_approved_marks(): void
    {
        $teacher = User::query()->where('login', 'T1001')->first();
        $exam = Exam::query()->first();
        $sec6A = Section::query()->where('name', 'A')->first();
        $math = Subject::query()->where('code', 'MATH-6')->first();
        $student = Student::query()->where('student_no', '2600001')->first();

        $this->actingAs($teacher)->post('/teacher/marks', [
            'exam_id' => $exam->id,
            'section_id' => $sec6A->id,
            'subject_id' => $math->id,
            'submit_action' => 'approved',
            'marks' => [$student->id => 10],
        ])->assertRedirect();

        $mark = Mark::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->where('subject_id', $math->id)->first();
        $this->assertEquals('92.00', (string) $mark->marks_obtained);
        $this->assertEquals('approved', $mark->status);
    }

    public function test_super_admin_marks_access_is_read_only(): void
    {
        $superAdmin = User::query()->where('login', 'superadmin')->first();
        $admin = User::query()->where('login', 'admin')->first();
        $exam = Exam::query()->first();
        $sec6A = Section::query()->where('name', 'A')->first();
        $math = Subject::query()->where('code', 'MATH-6')->first();

        $query = "?exam_id={$exam->id}&section_id={$sec6A->id}&subject_id={$math->id}";

        $this->actingAs($superAdmin)
            ->get("/admin/marks{$query}&popup=1")
            ->assertOk()
            ->assertSee('Read-Only View')
            ->assertDontSee('marksModalOpen')
            ->assertDontSee('Save Draft')
            ->assertDontSee('Save &amp; Approve', false);

        $this->actingAs($superAdmin)
            ->post('/admin/marks', [
                'exam_id' => $exam->id,
                'section_id' => $sec6A->id,
                'subject_id' => $math->id,
                'submit_action' => 'approved',
                'marks' => [],
            ])->assertForbidden();

        // Admin retains marks entry access & popup opens on Load Sheet (popup=1)
        $this->actingAs($admin)
            ->get("/admin/marks{$query}&popup=1")
            ->assertOk()
            ->assertSee('marksModalOpen: true', false)
            ->assertSee('Save Draft')
            ->assertSee('Save &amp; Approve', false);
    }

    public function test_result_calculator_orders_merit_list(): void
    {
        $exam = Exam::query()->first();
        $sec6A = Section::query()->where('name', 'A')->first();
        $list = app(ResultCalculatorService::class)->buildMeritList($exam->id, $sec6A->school_class_id, $sec6A->id, true);

        $this->assertCount(3, $list);
        $this->assertEquals('2600001', $list[0]['student']->student_no);
        $this->assertEquals(1, $list[0]['rank']);
    }
}
