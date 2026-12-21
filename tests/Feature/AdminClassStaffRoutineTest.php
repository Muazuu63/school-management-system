<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Subject;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClassStaffRoutineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_has_separate_class_staff_and_routine_pages_with_create_routine(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();

        // Class page (no Staff form mixed in)
        $this->actingAs($admin)->get('/admin/academics')
            ->assertOk()
            ->assertSee('Class &amp; Staff', false)
            ->assertSee('Classes, Sections &amp; Subjects', false)
            ->assertSee('Add Class')
            ->assertDontSee('Create Staff');

        // Staff page
        $this->actingAs($admin)->get('/admin/staff')
            ->assertOk()
            ->assertSee('Staff &amp; Teacher Assignments', false)
            ->assertSee('Create Staff')
            ->assertSee('Staff Directory');

        // Routine page with Full Routine Builder + Raw Data Import + Single Period
        $this->actingAs($admin)->get('/admin/timetable')
            ->assertOk()
            ->assertSee('+ Create Full Routine')
            ->assertSee('+ Raw Data Import')
            ->assertSee('Create Full Class Routine at Once')
            ->assertSee('Import Class Routine from Raw Data');
    }

    public function test_admin_can_bulk_create_full_routine_and_detects_clashes_atomically(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $sec = Section::query()->where('name', 'B')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $subjects = Subject::query()->where('school_class_id', $sec->school_class_id)->take(2)->get();
        $teacher = User::query()->where('login', 'T1002')->firstOrFail()->employee;

        // Valid batch saves cleanly (use late afternoon slot to avoid seeded classes)
        $this->actingAs($admin)->post('/admin/timetable/bulk-import', [
            'section_id' => $sec->id,
            'replace_existing' => '1',
            'periods' => [
                [
                    'day_of_week' => 'Wednesday',
                    'start_time' => '15:00',
                    'end_time' => '15:45',
                    'subject_id' => $subjects[0]->id,
                    'employee_id' => $teacher->id,
                    'room' => 'R-901',
                ],
                [
                    'day_of_week' => 'Wednesday',
                    'start_time' => '15:45',
                    'end_time' => '16:30',
                    'subject_id' => $subjects[1]->id,
                    'employee_id' => $teacher->id,
                    'room' => 'R-901',
                ],
            ],
        ])->assertRedirect(route('admin.timetable', ['section_id' => $sec->id]))
            ->assertSessionHas('ok');

        $this->assertSame(2, Timetable::query()->where('section_id', $sec->id)->where('day_of_week', 'Wednesday')->count());

        // Overlapping batch rolls back atomically
        $this->actingAs($admin)->post('/admin/timetable/bulk-import', [
            'section_id' => $sec->id,
            'periods' => [
                [
                    'day_of_week' => 'Thursday',
                    'start_time' => '15:00',
                    'end_time' => '15:45',
                    'subject_id' => $subjects[0]->id,
                    'employee_id' => $teacher->id,
                    'room' => 'R-902',
                ],
                [
                    'day_of_week' => 'Thursday',
                    'start_time' => '15:15',
                    'end_time' => '16:00',
                    'subject_id' => $subjects[1]->id,
                    'employee_id' => $teacher->id,
                    'room' => 'R-902',
                ],
            ],
        ])->assertSessionHas('error');

        $this->assertSame(0, Timetable::query()->where('section_id', $sec->id)->where('day_of_week', 'Thursday')->count());

        // Super Admin strictly blocked
        $this->actingAs($superAdmin)->post('/admin/timetable/bulk-import', [
            'section_id' => $sec->id,
            'periods' => [
                [
                    'day_of_week' => 'Thursday',
                    'start_time' => '14:00',
                    'end_time' => '14:45',
                    'subject_id' => $subjects[0]->id,
                    'employee_id' => $teacher->id,
                ],
            ],
        ])->assertForbidden();
    }

    public function test_super_admin_is_read_only_for_classes_staff_and_routine(): void
    {
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $sec = Section::query()->firstOrFail();
        $sub = Subject::query()->where('school_class_id', $sec->school_class_id)->firstOrFail();
        $teacher = User::query()->where('login', 'T1001')->firstOrFail()->employee;
        $tt = Timetable::query()->firstOrFail();

        $this->actingAs($superAdmin)->get('/admin/academics')
            ->assertOk()
            ->assertSee('Read-Only View')
            ->assertDontSee('Add Class');

        $this->actingAs($superAdmin)->get('/admin/staff')
            ->assertOk()
            ->assertSee('Read-Only View')
            ->assertDontSee('Create Staff');

        $this->actingAs($superAdmin)->get('/admin/timetable')
            ->assertOk()
            ->assertSee('Read-Only View')
            ->assertDontSee('+ Create Full Routine')
            ->assertDontSee('+ Raw Data Import');

        $this->actingAs($superAdmin)->post('/admin/timetable', [
            'section_id' => $sec->id,
            'subject_id' => $sub->id,
            'employee_id' => $teacher->id,
            'day_of_week' => 'Sunday',
            'start_time' => '14:00',
            'end_time' => '14:45',
        ])->assertForbidden();

        $this->actingAs($superAdmin)->delete("/admin/timetable/{$tt->id}")->assertForbidden();
        $this->actingAs($superAdmin)->post('/admin/academics/classes', ['name' => 'Blocked', 'numeric_level' => 1])->assertForbidden();
        $this->actingAs($superAdmin)->post('/admin/academics/staff', [])->assertForbidden();

        $this->actingAs($superAdmin)->put("/admin/staff/{$teacher->id}", [])->assertForbidden();
        $this->actingAs($superAdmin)->delete("/admin/staff/{$teacher->id}")->assertForbidden();
    }

    public function test_admin_can_edit_and_remove_staff_and_assignment_rejects_wrong_class_subject(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();

        // Create a temporary staff member
        $this->actingAs($admin)->post('/admin/academics/staff', [
            'name' => 'Temp Teacher',
            'employee_no' => 'T9901',
            'designation' => 'Assistant Teacher',
            'phone' => '01799000001',
            'basic_salary' => 20000,
            'role' => 'teacher',
            'password' => 'password123',
        ])->assertRedirect()->assertSessionHas('ok');

        $emp = \App\Models\Employee::query()->where('employee_no', 'T9901')->firstOrFail();

        // Edit staff
        $this->actingAs($admin)->put("/admin/staff/{$emp->id}", [
            'name' => 'Temp Teacher Updated',
            'employee_no' => 'T9901',
            'designation' => 'Senior Teacher',
            'phone' => '01799000002',
            'basic_salary' => 25000,
            'role' => 'teacher',
            'status' => 'inactive',
        ])->assertRedirect()->assertSessionHas('ok');

        $emp->refresh();
        $this->assertSame('Senior Teacher', $emp->designation);
        $this->assertSame('inactive', $emp->status);
        $this->assertFalse((bool) $emp->user->fresh()->is_active);

        // Assign rejects subject from another class
        $sec = Section::query()->firstOrFail();
        $otherClass = \App\Models\SchoolClass::query()->where('id', '!=', $sec->school_class_id)->first();
        if (! $otherClass) {
            $otherClass = \App\Models\SchoolClass::query()->create(['name' => 'Class 12', 'numeric_level' => 12, 'sort_order' => 12]);
        }
        $wrongSubject = Subject::query()->create([
            'school_class_id' => $otherClass->id,
            'name' => 'Wrong Class Subject',
            'code' => 'WRG-99',
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);

        $this->actingAs($admin)->post('/admin/academics/assignments', [
            'employee_id' => $emp->id,
            'section_id' => $sec->id,
            'subject_id' => $wrongSubject->id,
        ])->assertSessionHas('error');

        // Remove staff cleanly
        $this->actingAs($admin)->delete("/admin/staff/{$emp->id}")
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('employees', ['id' => $emp->id]);
        $this->assertDatabaseMissing('users', ['login' => 'T9901']);
    }

    public function test_removing_staff_with_historical_attendance_and_marks_preserves_records_without_fk_error(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $teacherUser = User::query()->where('login', 'T1001')->firstOrFail();
        $teacherEmp = $teacherUser->employee;

        // Seeded teacher T1001 may have attendance/marks/notices — ensure at least one attendance row is marked by T1001
        $student = \App\Models\Student::query()->firstOrFail();
        $att = \App\Models\Attendance::query()->create([
            'student_id' => $student->id,
            'school_class_id' => $student->school_class_id,
            'section_id' => $student->section_id,
            'date' => today()->subDays(5)->toDateString(),
            'attendance_time' => '10:00',
            'status' => 'present',
            'marked_by' => $teacherUser->id,
        ]);

        $this->actingAs($admin)->delete("/admin/staff/{$teacherEmp->id}")
            ->assertRedirect()
            ->assertSessionHas('ok');

        // Teacher removed cleanly
        $this->assertDatabaseMissing('employees', ['id' => $teacherEmp->id]);
        $this->assertDatabaseMissing('users', ['id' => $teacherUser->id]);

        // Historical attendance row preserved & reassigned to deleting admin
        $this->assertDatabaseHas('attendances', [
            'id' => $att->id,
            'marked_by' => $admin->id,
            'status' => 'present',
        ]);
    }

    public function test_admin_can_bulk_import_multi_class_teacher_routine_in_one_request(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $teacher = User::query()->where('login', 'T1001')->firstOrFail()->employee;
        $secA = Section::query()->firstOrFail();
        $subA = Subject::query()->where('school_class_id', $secA->school_class_id)->firstOrFail();

        $clsB = \App\Models\SchoolClass::query()->where('id', '!=', $secA->school_class_id)->first();
        if (! $clsB) {
            $clsB = \App\Models\SchoolClass::query()->create(['name' => 'Class 2', 'numeric_level' => 2, 'sort_order' => 2]);
        }
        $secB = Section::query()->firstOrCreate(['school_class_id' => $clsB->id, 'name' => 'None'], ['capacity' => 40]);
        $subB = Subject::query()->firstOrCreate(
            ['school_class_id' => $clsB->id, 'code' => 'ENG-MC2'],
            ['name' => 'English Grammar', 'full_marks' => 100, 'pass_marks' => 33]
        );

        $this->actingAs($admin)->post('/admin/timetable/bulk-import', [
            'section_id' => '',
            'periods' => [
                [
                    'section_id' => $secA->id,
                    'day_of_week' => 'Saturday',
                    'start_time' => '07:00',
                    'end_time' => '07:40',
                    'subject_id' => $subA->id,
                    'employee_id' => $teacher->id,
                ],
                [
                    'section_id' => $secB->id,
                    'day_of_week' => 'Saturday',
                    'start_time' => '08:20',
                    'end_time' => '09:00',
                    'subject_id' => $subB->id,
                    'employee_id' => $teacher->id,
                ],
            ],
        ])->assertRedirect(route('admin.timetable'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('timetables', [
            'section_id' => $secA->id,
            'subject_id' => $subA->id,
            'start_time' => '07:00',
            'end_time' => '07:40',
        ]);
        $this->assertDatabaseHas('timetables', [
            'section_id' => $secB->id,
            'subject_id' => $subB->id,
            'start_time' => '08:20',
            'end_time' => '09:00',
        ]);

        // Routine day view links to dedicated teacher routine page
        $this->actingAs($admin)->get('/admin/timetable')
            ->assertOk()
            ->assertSee(route('admin.timetable.teacher', ['employee' => $teacher->id, 'day' => 'Saturday']), false);

        // Dedicated teacher routine page loads with day filter & print option
        $this->actingAs($admin)->get(route('admin.timetable.teacher', ['employee' => $teacher->id, 'day' => 'Saturday']))
            ->assertOk()
            ->assertSee('Print Routine')
            ->assertSee('07:00 – 07:40')
            ->assertSee('English Grammar')
            ->assertSee('Remove');

        // Super Admin can view read-only (no Remove button)
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin)->get(route('admin.timetable.teacher', ['employee' => $teacher->id]))
            ->assertOk()
            ->assertSee('All Days')
            ->assertDontSee('Remove');

        // Student blocked
        $student = User::query()->where('role', 'student')->firstOrFail();
        $this->actingAs($student)->get(route('admin.timetable.teacher', ['employee' => $teacher->id]))->assertForbidden();

        // Copy Saturday routine -> Sunday & Monday (skipping any existing clashes safely)
        $this->actingAs($admin)->get('/admin/timetable')->assertOk()->assertSee('Copy Day →');
        $this->actingAs($admin)->get(route('admin.timetable.teacher', ['employee' => $teacher->id, 'day' => 'Saturday']))
            ->assertOk()
            ->assertSee('Copy Saturday → Other Days');

        $this->actingAs($admin)->post('/admin/timetable/copy-day', [
            'source_day' => 'Saturday',
            'employee_id' => $teacher->id,
            'target_days' => ['Sunday', 'Monday'],
        ])->assertRedirect()->assertSessionHas('ok');

        $this->assertDatabaseHas('timetables', [
            'employee_id' => $teacher->id,
            'day_of_week' => 'Sunday',
            'start_time' => '07:00',
            'end_time' => '07:40',
        ]);
        $this->assertDatabaseHas('timetables', [
            'employee_id' => $teacher->id,
            'day_of_week' => 'Monday',
            'start_time' => '08:20',
            'end_time' => '09:00',
        ]);

        // Verify teacher_assignments were auto-created so Teacher's Class/Subject/Student Lists show it immediately
        $this->assertDatabaseHas('teacher_assignments', [
            'employee_id' => $teacher->id,
            'section_id' => $secB->id,
            'subject_id' => $subB->id,
        ]);

        // Super Admin strictly blocked from copy-day
        $this->actingAs($superAdmin)->post('/admin/timetable/copy-day', [
            'source_day' => 'Saturday',
            'target_days' => ['Tuesday'],
        ])->assertForbidden();
    }

    public function test_teacher_and_student_routine_show_day_cards_first_and_open_day_on_separate_page(): void
    {
        $teacherUser = User::query()->where('login', 'T1001')->firstOrFail();
        $teacherEmp = $teacherUser->employee;
        $studentUser = User::query()->where('role', 'student')->firstOrFail();
        $student = $studentUser->student;
        $subject = Subject::query()->where('school_class_id', $student->school_class_id)->firstOrFail();

        Timetable::query()->firstOrCreate(
            [
                'academic_year_id' => $student->academic_year_id ?? \App\Models\AcademicYear::query()->where('is_current', true)->value('id'),
                'section_id' => $student->section_id,
                'day_of_week' => 'Saturday',
                'start_time' => '15:00',
            ],
            [
                'school_class_id' => $student->school_class_id,
                'subject_id' => $subject->id,
                'employee_id' => $teacherEmp->id,
                'end_time' => '15:45',
                'room' => 'R-105',
            ]
        );

        // Teacher Step 1: Day cards only
        $this->actingAs($teacherUser)->get('/teacher/timetable')
            ->assertOk()
            ->assertSee('Select a Day to View Classes')
            ->assertSee('View schedule →')
            ->assertSee(route('teacher.timetable', ['day' => 'Saturday']), false)
            ->assertDontSee('Print Saturday');

        // Teacher Step 2: Separate day page with Take Attendance link
        $this->actingAs($teacherUser)->get('/teacher/timetable?day=Saturday')
            ->assertOk()
            ->assertSee('← All Days')
            ->assertSee('Print Saturday')
            ->assertSee($subject->name)
            ->assertSee('03:00 PM – 03:45 PM')
            ->assertSee('Take Attendance →');

        // Student Step 1: Day cards only
        $this->actingAs($studentUser)->get('/student/timetable')
            ->assertOk()
            ->assertSee('Select a Day to View Classes')
            ->assertSee(route('student.timetable', ['day' => 'Saturday']), false)
            ->assertDontSee('Print Saturday');

        // Student Step 2: Separate day page without Take Attendance button
        $this->actingAs($studentUser)->get('/student/timetable?day=Saturday')
            ->assertOk()
            ->assertSee('← All Days')
            ->assertSee('Print Saturday')
            ->assertSee($subject->name)
            ->assertSee($teacherUser->name)
            ->assertDontSee('Take Attendance →');
    }
}
