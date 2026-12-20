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

        $response = $this->actingAs($teacher)->post('/teacher/classes/bulk-import', [
            'class_name' => 'Class 9',
            'section_name' => 'A',
            'students' => [
                ['name' => 'Ayaan Karim', 'student_no' => '2600001'], // existing student moved/updated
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
}
