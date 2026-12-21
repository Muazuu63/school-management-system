<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassAndSubjectEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_edit_class_section_button_is_removed_from_attendance_page(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $sec = $teacher->employee->assignments()->firstOrFail()->section;

        $this->actingAs($teacher)->get("/teacher/attendance?section_id={$sec->id}")
            ->assertOk()
            ->assertDontSee('Edit Class / Section (');

        $this->actingAs($admin)->get("/admin/attendance?section_id={$sec->id}")
            ->assertOk()
            ->assertDontSee('Edit Class / Section (');
    }

    public function test_teacher_can_edit_class_from_class_list_and_redirects_back_to_classes(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec = $teacher->employee->assignments()->firstOrFail()->section;

        $this->actingAs($teacher)->get('/teacher/classes')
            ->assertOk()
            ->assertSee('Edit Class / Section');

        $this->actingAs($teacher)->put("/teacher/sections/{$sec->id}", [
            'class_name' => $sec->schoolClass->name,
            'section_name' => 'A',
            'room' => 'Room 305',
            'capacity' => 55,
            'redirect_to' => 'classes',
        ])->assertRedirect(route('teacher.classes'))
            ->assertSessionHas('ok');

        $sec->refresh();
        $this->assertSame('Room 305', $sec->room);
        $this->assertSame(55, $sec->capacity);
    }

    public function test_teacher_can_edit_assigned_subject_and_is_blocked_from_unassigned(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $assignedClassIds = $teacher->employee->assignments()->where('is_class_teacher', true)->pluck('school_class_id');
        $assignedSubjectIds = $teacher->employee->assignments()->pluck('subject_id')->filter();

        $assigned = Subject::query()
            ->where(function ($q) use ($assignedClassIds, $assignedSubjectIds) {
                $q->whereIn('id', $assignedSubjectIds)
                    ->orWhereIn('school_class_id', $assignedClassIds);
            })
            ->firstOrFail();

        $otherClass = SchoolClass::query()->create(['name' => 'Class 11', 'numeric_level' => 11, 'sort_order' => 11]);
        $unassigned = Subject::query()->create([
            'school_class_id' => $otherClass->id,
            'name' => 'Physics',
            'code' => 'PHY-11',
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);

        $this->actingAs($teacher)->get('/teacher/subjects')
            ->assertOk()
            ->assertSee('Select a Class to View Subjects')
            ->assertSee($assigned->schoolClass->name);

        $this->actingAs($teacher)->get("/teacher/subjects?class_id={$assigned->school_class_id}")
            ->assertOk()
            ->assertSee($assigned->name)
            ->assertSee('Update Subject Details');

        $this->actingAs($teacher)->put("/teacher/subjects/{$assigned->id}", [
            'name' => $assigned->name.' Revised',
            'code' => 'REV-01',
            'full_marks' => 50,
            'pass_marks' => 17,
        ])->assertRedirect()->assertSessionHas('ok');

        $assigned->refresh();
        $this->assertStringEndsWith('Revised', $assigned->name);
        $this->assertSame('REV-01', $assigned->code);
        $this->assertEquals(50, (float) $assigned->full_marks);
        $this->assertEquals(17, (float) $assigned->pass_marks);

        // Unassigned subject blocked
        $this->actingAs($teacher)->put("/teacher/subjects/{$unassigned->id}", [
            'name' => 'Hacked',
            'code' => 'HACK',
            'full_marks' => 100,
            'pass_marks' => 33,
        ])->assertForbidden();

        $this->actingAs($teacher)->delete("/teacher/subjects/{$unassigned->id}")->assertForbidden();
    }

    public function test_admin_can_delete_unused_subject_and_super_admin_is_read_only(): void
    {
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $cls = SchoolClass::query()->firstOrFail();

        $unused = Subject::query()->create([
            'school_class_id' => $cls->id,
            'name' => 'Temp Subject',
            'code' => 'TMP-99',
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);

        $this->actingAs($superAdmin)->put("/admin/subjects/{$unused->id}", [
            'name' => 'Blocked',
            'code' => 'BLK',
            'full_marks' => 100,
            'pass_marks' => 33,
        ])->assertForbidden();

        $this->actingAs($superAdmin)->delete("/admin/subjects/{$unused->id}")->assertForbidden();

        $this->actingAs($admin)->get('/admin/academics')->assertOk()->assertSee('Temp Subject');
        $this->actingAs($admin)->delete("/admin/subjects/{$unused->id}")
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('subjects', ['id' => $unused->id]);
    }

    public function test_renaming_class_in_class_list_updates_subject_student_and_exam_schedule_lists(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $employee = $teacher->employee;

        // Create an isolated single-section class with a subject and student assigned to T1001
        $oldClass = SchoolClass::query()->create(['name' => 'Class 12', 'numeric_level' => 12, 'sort_order' => 12]);
        $sec = Section::query()->create(['school_class_id' => $oldClass->id, 'name' => 'None', 'capacity' => 30]);
        $sub = Subject::query()->create([
            'school_class_id' => $oldClass->id,
            'name' => 'ICT Sync Test',
            'code' => 'ICT-12',
            'full_marks' => 100,
            'pass_marks' => 33,
        ]);

        $year = \App\Models\AcademicYear::current();
        \App\Models\TeacherAssignment::query()->create([
            'academic_year_id' => $year->id,
            'employee_id' => $employee->id,
            'school_class_id' => $oldClass->id,
            'section_id' => $sec->id,
            'subject_id' => $sub->id,
            'is_class_teacher' => true,
        ]);

        $stuUser = User::query()->create([
            'name' => 'Sync Student',
            'login' => '2612001',
            'role' => 'student',
            'is_active' => true,
            'password' => 'password',
        ]);
        \App\Models\Student::query()->create([
            'user_id' => $stuUser->id,
            'student_no' => '2612001',
            'academic_year_id' => $year->id,
            'school_class_id' => $oldClass->id,
            'section_id' => $sec->id,
            'roll' => 1,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '01712000001',
            'admitted_on' => today()->toDateString(),
            'status' => 'active',
        ]);

        // Rename Class 12 -> Class 1 via Class List
        $this->actingAs($teacher)->put("/teacher/sections/{$sec->id}", [
            'class_name' => '1',
            'section_name' => 'None',
            'redirect_to' => 'classes',
        ])->assertRedirect(route('teacher.classes'));

        $this->actingAs($teacher)->get('/teacher/classes')->assertOk()->assertSee('Class 1');
        $this->actingAs($teacher)->get('/teacher/subjects')->assertOk()->assertSee('Class 1');
        $this->actingAs($teacher)->get('/teacher/students')->assertOk()->assertSee('Class 1');
        $this->actingAs($teacher)->get('/teacher/exams')->assertOk()->assertSee('Class 1');

        $sec->refresh();
        $this->actingAs($teacher)->get("/teacher/subjects?class_id={$sec->school_class_id}")
            ->assertOk()
            ->assertSee('ICT Sync Test');
        $this->actingAs($teacher)->get("/teacher/students?section_id={$sec->id}")
            ->assertOk()
            ->assertSee('Sync Student');
        $this->actingAs($teacher)->get("/teacher/exams?class_id={$sec->school_class_id}")
            ->assertOk()
            ->assertSee('ICT Sync Test');
    }

    public function test_moving_section_when_old_class_has_empty_sibling_section_syncs_subjects_and_keeps_lists_matching(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $oldClassId = $sec6A->school_class_id;

        // Clear Class 6 - B students so Class 6 - B is an empty sibling section (mirrors real scenario)
        $sec6B = Section::query()->where('name', 'B')->where('school_class_id', $oldClassId)->firstOrFail();
        \App\Models\Student::query()->where('section_id', $sec6B->id)->delete();

        // Move Class 6 - A -> Class 10 (new class)
        $this->actingAs($teacher)->put("/teacher/sections/{$sec6A->id}", [
            'class_name' => '10',
            'section_name' => 'None',
            'redirect_to' => 'classes',
        ])->assertRedirect(route('teacher.classes'));

        // Forget flash message so we check actual class cards, not "Updated Class 6 -> Class 10."
        session()->forget('ok');

        // Class List, Subject List, Student List, Exam Schedule MUST show Class 10 and NOT ghost Class 6
        foreach (['/teacher/classes', '/teacher/subjects', '/teacher/students', '/teacher/exams'] as $url) {
            $this->actingAs($teacher)->get($url)
                ->assertOk()
                ->assertSee('Class 10')
                ->assertDontSee('Class 6');
        }

        $sec6A->refresh();
        $this->actingAs($teacher)->get("/teacher/subjects?class_id={$sec6A->school_class_id}")
            ->assertOk()
            ->assertSee('Mathematics');
    }

    public function test_teacher_can_add_subject_from_class_list_and_is_blocked_from_unassigned_class(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $assignedClass = $teacher->employee->assignments()->firstOrFail()->schoolClass;
        $unassignedClass = SchoolClass::query()->create(['name' => 'Class 9', 'numeric_level' => 9, 'sort_order' => 9]);

        // Class List displays + Add Subject button
        $this->actingAs($teacher)->get('/teacher/classes')
            ->assertOk()
            ->assertSee('+ Add Subject to '.$assignedClass->name);

        // Add subject with blank code -> auto-generates unique code & auto-assigns teacher
        $this->actingAs($teacher)->post('/teacher/subjects', [
            'school_class_id' => $assignedClass->id,
            'name' => 'Bangla Grammar',
            'code' => '',
            'full_marks' => 50,
            'pass_marks' => 17,
        ])->assertRedirect()->assertSessionHas('ok');

        $created = Subject::query()->where('school_class_id', $assignedClass->id)->where('name', 'Bangla Grammar')->first();
        $this->assertNotNull($created);
        $this->assertNotEmpty($created->code);

        // Appears immediately on Subject List
        $this->actingAs($teacher)->get("/teacher/subjects?class_id={$assignedClass->id}")
            ->assertOk()
            ->assertSee('Bangla Grammar')
            ->assertSee('+ Bulk Import Subjects');

        // Unassigned class blocked
        $this->actingAs($teacher)->post('/teacher/subjects', [
            'school_class_id' => $unassignedClass->id,
            'name' => 'Unauthorized',
            'full_marks' => 100,
            'pass_marks' => 33,
        ])->assertForbidden();
    }

    public function test_teacher_can_bulk_import_subjects_at_once_and_is_blocked_from_unassigned_class(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $assignedClass = $teacher->employee->assignments()->firstOrFail()->schoolClass;
        $unassignedClass = SchoolClass::query()->create(['name' => 'Class 11', 'numeric_level' => 11, 'sort_order' => 11]);

        $this->actingAs($teacher)->get('/teacher/subjects')
            ->assertOk()
            ->assertSee('+ Bulk Import Subjects');

        $this->actingAs($teacher)->post('/teacher/subjects/bulk-import', [
            'school_class_id' => $assignedClass->id,
            'subjects' => [
                ['name' => 'Bangla 1st Paper', 'code' => '', 'full_marks' => 100, 'pass_marks' => 33],
                ['name' => 'ICT', 'code' => 'ICT-B1', 'full_marks' => 50, 'pass_marks' => 17],
                ['name' => 'Islam & Moral Education', 'code' => '', 'full_marks' => 100, 'pass_marks' => 33],
            ],
        ])->assertRedirect(route('teacher.subjects', ['class_id' => $assignedClass->id]))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('subjects', ['school_class_id' => $assignedClass->id, 'name' => 'Bangla 1st Paper']);
        $this->assertDatabaseHas('subjects', ['school_class_id' => $assignedClass->id, 'code' => 'ICT-B1', 'full_marks' => 50]);
        $this->assertDatabaseHas('subjects', ['school_class_id' => $assignedClass->id, 'name' => 'Islam & Moral Education']);

        // Blocked on unassigned class
        $this->actingAs($teacher)->post('/teacher/subjects/bulk-import', [
            'school_class_id' => $unassignedClass->id,
            'subjects' => [
                ['name' => 'Blocked', 'code' => '', 'full_marks' => 100, 'pass_marks' => 33],
            ],
        ])->assertForbidden();
    }
}
