<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkClassImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_bulk_import_new_class_and_students_and_open_attendance(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();

        // Without allow_transfer, moving an existing student from Class 6 - A is blocked
        $this->actingAs($teacher)->post('/teacher/classes/bulk-import', [
            'class_name' => 'Class 9',
            'section_name' => 'A',
            'students' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001'],
            ],
        ])->assertSessionHasErrors('students');
        $this->assertDatabaseHas('students', [
            'student_no' => '2600001',
            'section_id' => Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail()->id,
        ]);

        // With explicit allow_transfer = 1, transfer succeeds
        $response = $this->actingAs($teacher)->post('/teacher/classes/bulk-import', [
            'class_name' => 'Class 9',
            'section_name' => 'A',
            'allow_transfer' => 1,
            'students' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001'], // existing student explicitly transferred
                ['name' => 'Nadia Sultana', 'student_no' => '2600101'], // new student
                ['name' => 'Al-Amin Hossain', 'student_no' => '2600102'], // new hyphenated name
            ],
        ]);

        $class = SchoolClass::query()->where('name', 'Class 9')->firstOrFail();
        $section = Section::query()->where('school_class_id', $class->id)->where('name', 'A')->firstOrFail();

        $response->assertRedirect(route('teacher.attendance', [
            'section_id' => $section->id,
            'date' => today()->toDateString(),
        ]));

        // Verify students saved
        $this->assertEquals(3, Student::query()->where('section_id', $section->id)->count());
        $this->assertDatabaseHas('students', ['student_no' => '2600101', 'section_id' => $section->id]);
        $this->assertDatabaseHas('users', ['login' => '2600102', 'name' => 'Al-Amin Hossain']);

        // Verify teacher is auto-assigned and attendance shows Serial No + Student ID columns
        $this->actingAs($teacher)
            ->get("/teacher/attendance?section_id={$section->id}")
            ->assertOk()
            ->assertSee('Serial No')
            ->assertSee('Student ID')
            ->assertSee('Nadia Sultana')
            ->assertSee('2600101')
            ->assertSee('Al-Amin Hossain');
    }

    public function test_bulk_import_rejects_duplicate_student_ids(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();

        $this->actingAs($teacher)->post('/teacher/classes/bulk-import', [
            'class_name' => 'Class 10',
            'section_name' => 'A',
            'students' => [
                ['name' => 'Student One', 'student_no' => '2600999'],
                ['name' => 'Student Two', 'student_no' => '2600999'],
            ],
        ])->assertSessionHasErrors('students');

        $this->assertDatabaseMissing('school_classes', ['name' => 'Class 10']);
    }

    public function test_non_teachers_cannot_use_bulk_class_import(): void
    {
        foreach (['admin', 'superadmin', '2600001'] as $login) {
            $user = User::query()->where('login', $login)->firstOrFail();

            $this->actingAs($user)->post('/teacher/classes/bulk-import', [
                'class_name' => 'Class 11',
                'section_name' => 'A',
                'students' => [['name' => 'Test', 'student_no' => '2699999']],
            ])->assertForbidden();
        }
    }

    public function test_numeric_class_name_auto_formats_and_none_section_displays_cleanly(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();

        $this->actingAs($teacher)->post('/teacher/classes/bulk-import', [
            'class_name' => '7',
            'section_name' => 'None',
            'students' => [
                ['name' => 'Samiul Islam', 'student_no' => '2600201'],
            ],
        ])->assertRedirect();

        $section = Section::query()
            ->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 7'))
            ->where('name', 'None')
            ->firstOrFail();

        $this->actingAs($teacher)
            ->get("/teacher/attendance?section_id={$section->id}")
            ->assertOk()
            ->assertSee('Class 7')
            ->assertDontSee('Class 7 – None');
    }

    public function test_teacher_and_admin_can_rename_section_and_superadmin_cannot(): void
    {
        $teacher = User::query()->where('login', 'T1001')->firstOrFail();
        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $superAdmin = User::query()->where('login', 'superadmin')->firstOrFail();
        $sec6A = Section::query()->where('name', 'A')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();
        $sec6B = Section::query()->where('name', 'B')->whereHas('schoolClass', fn ($q) => $q->where('name', 'Class 6'))->firstOrFail();

        // Teacher can edit assigned section
        $this->actingAs($teacher)->put("/teacher/sections/{$sec6A->id}", [
            'class_name' => '6',
            'section_name' => 'C',
        ])->assertRedirect();
        $this->assertEquals('C', $sec6A->fresh()->name);

        // Teacher CANNOT edit unassigned section
        $this->actingAs($teacher)->put("/teacher/sections/{$sec6B->id}", [
            'class_name' => '6',
            'section_name' => 'Z',
        ])->assertForbidden();

        // Super Admin CANNOT edit or delete sections
        $this->actingAs($superAdmin)->put("/admin/sections/{$sec6A->id}", [
            'class_name' => '6',
            'section_name' => 'D',
        ])->assertForbidden();

        // Admin cannot delete section that still has students
        $this->actingAs($admin)->delete("/admin/sections/{$sec6A->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('sections', ['id' => $sec6A->id]);

        // Admin CAN rename section cleanly
        $this->actingAs($admin)->put("/admin/sections/{$sec6A->id}", [
            'class_name' => 'Class 6',
            'section_name' => 'A',
        ])->assertRedirect();
        $this->assertEquals('A', $sec6A->fresh()->name);
    }
}
