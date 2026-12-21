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

        // Routine page with + Create Routine button
        $this->actingAs($admin)->get('/admin/timetable')
            ->assertOk()
            ->assertSee('+ Create Routine')
            ->assertSee('Create Class Routine Period');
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
            ->assertDontSee('+ Create Routine');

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
    }
}
