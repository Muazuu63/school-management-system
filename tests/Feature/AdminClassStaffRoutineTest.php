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
    }
}
