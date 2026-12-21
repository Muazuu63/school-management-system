<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Certificate;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_remove_single_student_and_cleans_child_records_without_deleting_parent(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $student = Student::query()->where('student_no', '2600001')->firstOrFail();
        $studentUserId = $student->user_id;
        $parentUserId = $student->parent_user_id;

        // Attach a certificate, enrollment, fee invoice + payment, and unreturned library book
        StudentEnrollment::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $student->academic_year_id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'roll' => $student->roll,
            'status' => 'active',
            'started_on' => today()->toDateString(),
        ]);

        Certificate::query()->create([
            'student_id' => $student->id,
            'type' => 'bonafide',
            'certificate_no' => 'CERT-TEST-001',
            'verify_code' => 'VERIFY001',
            'issued_on' => today()->toDateString(),
            'status' => 'issued',
            'issued_by' => $admin->id,
        ]);

        $feeHead = FeeHead::query()->firstOrFail();
        $invoice = FeeInvoice::query()->create([
            'invoice_no' => 'INV-REM-001',
            'student_id' => $student->id,
            'fee_head_id' => $feeHead->id,
            'title' => 'Test Fee',
            'period' => '2027-02',
            'amount' => 1000,
            'paid_amount' => 500,
            'due_date' => today()->addDays(10)->toDateString(),
            'status' => 'partial',
        ]);

        FeePayment::query()->create([
            'receipt_no' => 'REC-REM-001',
            'fee_invoice_id' => $invoice->id,
            'amount' => 500,
            'method' => 'cash',
            'paid_on' => today()->toDateString(),
            'received_by' => $admin->id,
        ]);

        $book = Book::query()->create([
            'title' => 'Removal Test Book',
            'author' => 'Tester',
            'total_copies' => 5,
            'available_copies' => 3,
        ]);

        BookIssue::query()->create([
            'book_id' => $book->id,
            'student_id' => $student->id,
            'issued_on' => today()->toDateString(),
            'due_on' => today()->addDays(7)->toDateString(),
            'status' => 'issued',
            'issued_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/admin/students/remove')
            ->assertOk()
            ->assertSee('Remove Students')
            ->assertSee('2600001');

        $this->actingAs($admin)->delete("/admin/students/{$student->id}")
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('users', ['id' => $studentUserId]);
        $this->assertDatabaseMissing('certificates', ['student_id' => $student->id]);
        $this->assertDatabaseMissing('fee_invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('fee_payments', ['fee_invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('book_issues', ['student_id' => $student->id]);
        $this->assertDatabaseMissing('student_enrollments', ['student_id' => $student->id]);
        $this->assertDatabaseMissing('attendances', ['student_id' => $student->id]);
        $this->assertDatabaseMissing('marks', ['student_id' => $student->id]);

        // Unreturned book copy restored cleanly
        $this->assertSame(4, $book->fresh()->available_copies);

        // Parent account MUST remain intact
        if ($parentUserId) {
            $this->assertDatabaseHas('users', ['id' => $parentUserId]);
        }

        // Logged in activity_logs
        $this->assertTrue(DB::table('activity_logs')->where('action', 'students.removed')->exists());
    }

    public function test_admin_can_bulk_remove_selected_students(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $targets = Student::query()->orderBy('id')->take(2)->get();
        $keeper = Student::query()->whereNotIn('id', $targets->pluck('id'))->firstOrFail();

        $this->actingAs($admin)->post('/admin/students/bulk-remove', [
            'student_ids' => $targets->pluck('id')->all(),
        ])->assertRedirect()->assertSessionHas('ok');

        foreach ($targets as $st) {
            $this->assertDatabaseMissing('students', ['id' => $st->id]);
        }
        $this->assertDatabaseHas('students', ['id' => $keeper->id]);
    }

    public function test_admin_can_remove_by_id_range_and_id_list(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();

        // Remove range 2600001 - 2600002 in Class 6 - A
        $this->actingAs($admin)->post('/admin/students/remove-range', [
            'section_id' => $sec6A->id,
            'from_id' => '2600001',
            'to_id' => '2600002',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->assertDatabaseMissing('students', ['student_no' => '2600001']);
        $this->assertDatabaseMissing('students', ['student_no' => '2600002']);

        // Remove pasted list
        $remaining = Student::query()->orderBy('student_no')->take(2)->pluck('student_no')->all();
        $this->assertCount(2, $remaining);

        $this->actingAs($admin)->post('/admin/students/remove-range', [
            'student_nos' => implode("\n", $remaining),
        ])->assertRedirect()->assertSessionHas('ok');

        foreach ($remaining as $no) {
            $this->assertDatabaseMissing('students', ['student_no' => $no]);
        }
    }

    public function test_admin_can_clear_whole_section_only_when_confirmed(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $section = Student::query()->firstOrFail()->section;

        $this->actingAs($admin)->post('/admin/students/remove-section', [
            'section_id' => $section->id,
        ])->assertSessionHasErrors('confirm_clear_section');

        $this->assertTrue(Student::query()->where('section_id', $section->id)->exists());

        $this->actingAs($admin)->post('/admin/students/remove-section', [
            'section_id' => $section->id,
            'confirm_clear_section' => '1',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->assertFalse(Student::query()->where('section_id', $section->id)->exists());
    }

    public function test_teacher_is_scoped_to_assigned_sections(): void
    {
        $teacherUser = User::query()->where('login', 'T1001')->firstOrFail();
        $teacher = $teacherUser->employee;
        $assignedIds = $teacher->assignments()->pluck('section_id')->unique()->all();

        $allowedStudent = Student::query()->whereIn('section_id', $assignedIds)->firstOrFail();
        $unassignedSection = Section::query()->whereNotIn('id', $assignedIds)->firstOrFail();

        // Create a student inside an unassigned section
        $otherUser = User::query()->create([
            'name' => 'Outside Student',
            'login' => '2699999',
            'role' => 'student',
            'is_active' => true,
            'password' => 'password',
        ]);
        $outsideStudent = Student::query()->create([
            'user_id' => $otherUser->id,
            'student_no' => '2699999',
            'academic_year_id' => $allowedStudent->academic_year_id,
            'school_class_id' => $unassignedSection->school_class_id,
            'section_id' => $unassignedSection->id,
            'roll' => 99,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '01700000099',
            'admitted_on' => today()->toDateString(),
            'status' => 'active',
        ]);

        // Teacher can ONLY view student list (no Remove Students links or actions)
        $this->actingAs($teacherUser)->get('/teacher/students')
            ->assertOk()
            ->assertDontSee('Remove Students');

        $this->actingAs($teacherUser)->get("/teacher/students?section_id={$allowedStudent->section_id}")
            ->assertOk()
            ->assertSee($allowedStudent->student_no)
            ->assertDontSee('Remove Students')
            ->assertDontSee('teacher.students.destroy');

        // Teacher is strictly forbidden from ALL student removal endpoints (even assigned students)
        $this->actingAs($teacherUser)->get('/teacher/students/remove')->assertForbidden();
        $this->actingAs($teacherUser)->delete("/teacher/students/{$allowedStudent->id}")->assertForbidden();
        $this->actingAs($teacherUser)->post('/teacher/students/bulk-remove', [
            'student_ids' => [$allowedStudent->id],
        ])->assertForbidden();
        $this->actingAs($teacherUser)->post('/teacher/students/remove-range', [
            'from_id' => $allowedStudent->student_no,
            'to_id' => $allowedStudent->student_no,
        ])->assertForbidden();
        $this->actingAs($teacherUser)->post('/teacher/students/remove-section', [
            'section_id' => $allowedStudent->section_id,
            'confirm_clear_section' => '1',
        ])->assertForbidden();

        // Admin endpoints also forbidden for Teacher
        $this->actingAs($teacherUser)->get('/admin/students/remove')->assertForbidden();
        $this->actingAs($teacherUser)->delete("/admin/students/{$allowedStudent->id}")->assertForbidden();

        // Both students remain untouched in DB
        $this->assertDatabaseHas('students', ['id' => $allowedStudent->id]);
        $this->assertDatabaseHas('students', ['id' => $outsideStudent->id]);
    }

    public function test_super_admin_student_and_parent_are_forbidden_from_removing_students(): void
    {
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $studentUser = User::query()->where('role', 'student')->firstOrFail();
        $parentUser = User::query()->where('role', 'parent')->firstOrFail();
        $student = Student::query()->firstOrFail();

        foreach ([$superAdmin, $studentUser, $parentUser] as $actor) {
            $this->actingAs($actor)->get('/admin/students/remove')->assertForbidden();
            $this->actingAs($actor)->delete("/admin/students/{$student->id}")->assertForbidden();
            $this->actingAs($actor)->post('/admin/students/bulk-remove', ['student_ids' => [$student->id]])->assertForbidden();
            $this->actingAs($actor)->post('/admin/students/remove-range', ['from_id' => $student->student_no, 'to_id' => $student->student_no])->assertForbidden();
            $this->actingAs($actor)->post('/admin/students/remove-section', ['section_id' => $student->section_id, 'confirm_clear_section' => '1'])->assertForbidden();
        }

        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }
}
